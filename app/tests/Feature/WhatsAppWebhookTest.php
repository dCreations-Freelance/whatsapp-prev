<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Message;
use App\Services\WhatsApp\WhatsAppStatusNormalizer;
use App\Services\WhatsApp\WhatsAppWebhookParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $verifyToken = 'verify-token-test';

    private string $appSecret = 'app-secret-test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.whatsapp.verify_token', $this->verifyToken);
        config()->set('services.whatsapp.app_secret', $this->appSecret);
        config()->set('services.whatsapp.templates.first_reminder', 'first_reminder');
        config()->set('services.whatsapp.templates.second_reminder', 'second_reminder');

        $this->app->bind(WhatsAppWebhookParser::class, fn () => new WhatsAppWebhookParser(new WhatsAppStatusNormalizer));
    }

    public function test_verify_endpoint_accepts_valid_token(): void
    {
        $response = $this->get(route('webhooks.whatsapp.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => $this->verifyToken,
            'hub_challenge' => '12345',
        ]));

        $response->assertOk();
        $this->assertSame('12345', $response->getContent());
    }

    public function test_verify_endpoint_rejects_invalid_token(): void
    {
        $response = $this->get(route('webhooks.whatsapp.verify', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong',
            'hub_challenge' => '12345',
        ]));

        $response->assertForbidden();
    }

    public function test_verify_endpoint_rejects_wrong_mode(): void
    {
        $response = $this->get(route('webhooks.whatsapp.verify', [
            'hub_mode' => 'unsubscribe',
            'hub_verify_token' => $this->verifyToken,
            'hub_challenge' => '12345',
        ]));

        $response->assertForbidden();
    }

    public function test_handle_rejects_missing_signature(): void
    {
        $payload = json_encode(['entry' => []]);

        $this->call(
            'POST',
            route('webhooks.whatsapp.handle'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        )->assertStatus(401);
    }

    public function test_handle_rejects_invalid_signature(): void
    {
        $payload = json_encode(['entry' => []]);
        $badSignature = 'sha256='.hash_hmac('sha256', $payload, 'wrong-secret');

        $response = $this->call(
            'POST',
            route('webhooks.whatsapp.handle'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $badSignature,
            ],
            $payload
        );

        $response->assertStatus(401);
    }

    public function test_handle_processes_incoming_message_for_known_client(): void
    {
        $client = Client::factory()->create(['phone' => '+34600000000']);
        $payload = $this->buildIncomingPayload('34600000000', 'wamid.IN1', 'Quiero 12 cajas', 1700000000);
        $this->postWebhook($payload);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'whatsapp',
            'direction' => 'incoming',
            'provider_message_id' => 'wamid.IN1',
            'body' => 'Quiero 12 cajas',
            'status' => 'received',
        ]);

        $client->refresh();
        $this->assertNotNull($client->last_contacted_at);
    }

    public function test_handle_processes_incoming_message_for_unknown_phone(): void
    {
        $payload = $this->buildIncomingPayload('34999999999', 'wamid.UNK', 'Hola', 1700000000);
        $response = $this->postWebhook($payload);

        $response->assertOk()->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('messages', [
            'client_id' => null,
            'provider' => 'whatsapp',
            'direction' => 'incoming',
            'provider_message_id' => 'wamid.UNK',
            'status' => 'received',
        ]);
    }

    public function test_handle_processes_status_update_to_delivered(): void
    {
        $message = Message::factory()->outgoing()->create([
            'provider_message_id' => 'wamid.S1',
        ]);

        $payload = $this->buildStatusPayload('wamid.S1', 'delivered', 1700000200);
        $this->postWebhook($payload);

        $message->refresh();
        $this->assertNotNull($message->delivered_at);
    }

    public function test_handle_processes_status_update_to_read(): void
    {
        $message = Message::factory()->outgoing()->create([
            'provider_message_id' => 'wamid.S2',
        ]);

        $payload = $this->buildStatusPayload('wamid.S2', 'read', 1700000300);
        $this->postWebhook($payload);

        $message->refresh();
        $this->assertNotNull($message->delivered_at);
        $this->assertNotNull($message->read_at);
    }

    public function test_handle_processes_status_update_to_failed_with_error(): void
    {
        $message = Message::factory()->outgoing()->create([
            'provider_message_id' => 'wamid.S3',
        ]);

        $payload = $this->buildStatusPayload('wamid.S3', 'failed', 1700000400, [
            'code' => 131031,
            'message' => 'Number not registered',
        ]);
        $this->postWebhook($payload);

        $message->refresh();
        $this->assertSame('error', $message->status);
        $this->assertSame('131031', $message->error_code);
        $this->assertSame('Numero de telefono no registrado en WhatsApp.', $message->error_message);
    }

    public function test_handle_responds_200_even_when_no_entries(): void
    {
        $payload = json_encode(['object' => 'whatsapp_business_account', 'entry' => []]);

        $response = $this->postWebhook($payload);

        $response->assertOk()->assertJson(['status' => 'ok']);
    }

    private function postWebhook(string $payload): TestResponse
    {
        $signature = 'sha256='.hash_hmac('sha256', $payload, $this->appSecret);

        return $this->call(
            'POST',
            route('webhooks.whatsapp.handle'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_HUB_SIGNATURE_256' => $signature,
            ],
            $payload
        );
    }

    private function buildIncomingPayload(string $from, string $id, string $body, int $timestamp): string
    {
        return json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '111',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '999'],
                        'contacts' => [[
                            'profile' => ['name' => 'Test'],
                            'wa_id' => $from,
                        ]],
                        'messages' => [[
                            'from' => $from,
                            'id' => $id,
                            'timestamp' => (string) $timestamp,
                            'type' => 'text',
                            'text' => ['body' => $body],
                        ]],
                    ],
                ]],
            ]],
        ]);
    }

    private function buildStatusPayload(string $id, string $status, int $timestamp, ?array $error = null): string
    {
        $statusEntry = [
            'id' => $id,
            'status' => $status,
            'timestamp' => (string) $timestamp,
            'recipient_id' => '34600000000',
        ];

        if ($error !== null) {
            $statusEntry['errors'] = [$error];
        }

        return json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '111',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '999'],
                        'statuses' => [$statusEntry],
                    ],
                ]],
            ]],
        ]);
    }
}
