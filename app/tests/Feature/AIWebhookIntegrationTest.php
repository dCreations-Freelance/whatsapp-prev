<?php

namespace Tests\Feature;

use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Message;
use App\Models\Order;
use App\Services\AI\AiResponse;
use App\Services\AI\Contracts\AiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Support\FakeAiClient;
use Tests\TestCase;

class AIWebhookIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private FakeAiClient $ai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ai = new FakeAiClient;
        $this->app->instance(AiClient::class, $this->ai);
    }

    public function test_whatsapp_webhook_triggers_ai_for_known_client_and_creates_order(): void
    {
        $client = Client::factory()->create(['phone' => '+34611223344']);

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->payload('confirm_usual_order', 0.9)),
            $this->payload('confirm_usual_order', 0.9),
        ));

        $payload = $this->whatsappPayload('34611223344', 'Confirmo');

        $this->postJson('/webhooks/whatsapp', $payload)->assertOk();

        $this->assertSame(1, Message::query()->where('client_id', $client->id)->count());
        $this->assertSame(1, AIInterpretation::query()->where('client_id', $client->id)->count());
        $this->assertSame(1, Order::query()->where('client_id', $client->id)->count());
    }

    public function test_whatsapp_webhook_swallows_ai_failure_and_still_returns_200(): void
    {
        $client = Client::factory()->create(['phone' => '+34611223344']);

        $this->ai->queueResponse(AiResponse::failure('http_error:500'));

        $payload = $this->whatsappPayload('34611223344', 'Algo');

        $this->postJson('/webhooks/whatsapp', $payload)->assertOk();

        $this->assertSame(1, Message::query()->where('client_id', $client->id)->count());
        $this->assertSame(1, AIInterpretation::query()->where('client_id', $client->id)->count());
        $this->assertSame(0, Order::query()->where('client_id', $client->id)->count());
    }

    public function test_telegram_webhook_triggers_ai_for_known_client(): void
    {
        config()->set('services.telegram.bot_token', 'bot-token');
        config()->set('services.telegram.webhook_secret', 'tg-secret');

        $client = Client::factory()->create(['provider_chat_id' => '99887766']);

        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->payload('modify_order', 0.8)),
            $this->payload('modify_order', 0.8),
        ));

        $update = [
            'update_id' => 12345,
            'message' => [
                'message_id' => 99,
                'from' => ['id' => 99887766, 'is_bot' => false, 'first_name' => 'Pepe'],
                'chat' => ['id' => 99887766, 'type' => 'private'],
                'date' => Carbon::now()->timestamp,
                'text' => 'Modifica el pedido',
            ],
        ];

        $this->postJson('/webhooks/telegram', $update, [
            'X-Telegram-Bot-Api-Secret-Token' => 'tg-secret',
        ])->assertOk();

        $this->assertSame(1, AIInterpretation::query()->where('client_id', $client->id)->count());
        $this->assertSame(1, Order::query()->where('client_id', $client->id)->count());
    }

    public function test_unknown_client_does_not_trigger_ai(): void
    {
        $this->ai->queueResponse(AiResponse::ok(
            json_encode($this->payload('confirm_usual_order', 0.9)),
            $this->payload('confirm_usual_order', 0.9),
        ));

        $payload = $this->whatsappPayload('34999999999', 'Hola');

        $this->postJson('/webhooks/whatsapp', $payload)->assertOk();

        $this->assertSame(0, AIInterpretation::query()->count());
        $this->assertSame(1, Message::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function whatsappPayload(string $from, string $body): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'messages' => [[
                            'from' => $from,
                            'id' => 'wamid.'.uniqid(),
                            'type' => 'text',
                            'timestamp' => Carbon::now()->timestamp,
                            'text' => ['body' => $body],
                        ]],
                        'contacts' => [['profile' => ['name' => 'Test'], 'wa_id' => $from]],
                    ],
                    'field' => 'messages',
                ]],
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $intent, float $confidence): array
    {
        return [
            'intent' => $intent,
            'confidence' => $confidence,
            'needs_human_review' => false,
            'summary' => 'Test',
            'interpreted_order' => null,
            'questions_or_warnings' => [],
        ];
    }
}
