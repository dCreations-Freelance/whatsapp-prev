<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\Telegram\TelegramWebhookParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    use RefreshDatabase;

    private string $webhookSecret = 'tg-secret-test';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.telegram.webhook_secret', $this->webhookSecret);
        config()->set('services.telegram.bot_token', 'test-token');

        $this->app->bind(TelegramWebhookParser::class, fn () => new TelegramWebhookParser);
    }

    public function test_handle_rejects_missing_secret_token(): void
    {
        $payload = json_encode(['update_id' => 1]);

        $this->postWebhook($payload, withSecret: false)
            ->assertStatus(401);
    }

    public function test_handle_rejects_invalid_secret_token(): void
    {
        $payload = json_encode(['update_id' => 1]);

        $response = $this->call(
            'POST',
            route('webhooks.telegram.handle'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'wrong-secret',
            ],
            $payload
        );

        $response->assertStatus(401);
    }

    public function test_handle_processes_incoming_message_for_known_client(): void
    {
        $client = Client::factory()->create([
            'phone' => '+34600000000',
            'provider_chat_id' => '555111222',
        ]);
        $payload = $this->buildIncomingPayload('555111222', 100, 'Quiero 12 cajas', 1700000000);
        $this->postWebhook($payload);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'telegram',
            'direction' => 'incoming',
            'provider_message_id' => '100',
            'body' => 'Quiero 12 cajas',
            'status' => 'received',
        ]);

        $client->refresh();
        $this->assertNotNull($client->last_contacted_at);
    }

    public function test_handle_processes_incoming_message_for_unknown_chat_id(): void
    {
        $payload = $this->buildIncomingPayload('999999999', 200, 'Hola', 1700000000);
        $response = $this->postWebhook($payload);

        $response->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('messages', [
            'client_id' => null,
            'provider' => 'telegram',
            'direction' => 'incoming',
            'provider_message_id' => '200',
            'status' => 'received',
        ]);
    }

    public function test_handle_responds_ok_even_on_invalid_payload(): void
    {
        $payload = json_encode(['update_id' => 1, 'message' => ['text' => '']]);
        $response = $this->postWebhook($payload);

        $response->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_handle_accepts_request_without_secret_when_not_configured(): void
    {
        config()->set('services.telegram.webhook_secret', '');

        $payload = json_encode(['update_id' => 1, 'message' => [
            'message_id' => 1,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'date' => 1700000000,
            'text' => 'Sin secret',
        ]]);

        $this->postWebhook($payload, withSecret: false)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('messages', [
            'body' => 'Sin secret',
            'provider' => 'telegram',
            'status' => 'received',
        ]);
    }

    public function test_handle_ignores_non_text_messages(): void
    {
        $payload = json_encode(['update_id' => 1, 'message' => [
            'message_id' => 1,
            'from' => ['id' => 1, 'first_name' => 'A'],
            'chat' => ['id' => 1, 'type' => 'private'],
            'date' => 1700000000,
            'sticker' => ['file_id' => 'sticker-1'],
        ]]);

        $response = $this->postWebhook($payload);

        $response->assertOk()->assertJson(['ok' => true]);
        $this->assertDatabaseCount('messages', 0);
    }

    private function postWebhook(string $payload, bool $withSecret = true): TestResponse
    {
        $headers = ['CONTENT_TYPE' => 'application/json'];

        if ($withSecret) {
            $headers['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] = $this->webhookSecret;
        }

        return $this->call(
            'POST',
            route('webhooks.telegram.handle'),
            [],
            [],
            [],
            $headers,
            $payload
        );
    }

    private function buildIncomingPayload(string $chatId, int $messageId, string $body, int $timestamp): string
    {
        return json_encode([
            'update_id' => $messageId,
            'message' => [
                'message_id' => $messageId,
                'from' => [
                    'id' => (int) $chatId,
                    'first_name' => 'Test',
                ],
                'chat' => [
                    'id' => (int) $chatId,
                    'type' => 'private',
                ],
                'date' => $timestamp,
                'text' => $body,
            ],
        ]);
    }
}
