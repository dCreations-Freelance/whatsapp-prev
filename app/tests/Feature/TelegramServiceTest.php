<?php

namespace Tests\Feature;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Services\Telegram\TelegramService;
use App\Services\Telegram\TelegramStatusNormalizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.telegram.api_base_url', 'https://api.telegram.org');
        config()->set('services.telegram.parse_mode', '');
    }

    private function makeService(): TelegramService
    {
        return new TelegramService(
            $this->app->make(Factory::class),
            new TelegramStatusNormalizer,
        );
    }

    public function test_service_implements_messaging_interface(): void
    {
        $service = $this->makeService();

        $this->assertSame('telegram', $service->name());
        $this->assertInstanceOf(MessagingService::class, $service);
    }

    public function test_send_message_without_credentials_uses_fake_mode(): void
    {
        config()->set('services.telegram.bot_token', null);

        Http::fake();

        $client = Client::factory()->withConsent()->create([
            'name' => 'Bar Pepe',
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
            'usual_order' => '10 cajas',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('pending_credentials', $message->status);
        $this->assertNull($message->provider_message_id);
        $this->assertSame('telegram', $message->provider);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'telegram',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'pending_credentials',
            'provider_message_id' => null,
        ]);
    }

    public function test_send_message_with_credentials_posts_to_telegram_api(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => [
                    'message_id' => 999,
                    'date' => 1700000000,
                    'chat' => ['id' => 555111222, 'type' => 'private'],
                    'text' => 'Hola',
                ],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create([
            'name' => 'Bar Pepe',
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
            'usual_order' => '10 cajas',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertSent(function (Request $request) {
            if (! str_contains($request->url(), '/bottest-bot-token/sendMessage')) {
                return false;
            }

            $body = $request->data();

            return $body['chat_id'] === '555111222'
                && str_contains($body['text'], 'Bar Pepe')
                && str_contains($body['text'], '10 cajas');
        });

        $this->assertSame('sent', $message->status);
        $this->assertSame('999', $message->provider_message_id);
        $this->assertSame('telegram', $message->provider);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'telegram',
            'direction' => 'outgoing',
            'template_name' => 'first_reminder',
            'status' => 'sent',
            'provider_message_id' => '999',
        ]);
    }

    public function test_send_message_records_error_on_api_failure(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => false,
                'error_code' => 403,
                'description' => 'Forbidden: bot was blocked by the user',
            ], 403),
        ]);

        $client = Client::factory()->withConsent()->create([
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        $this->assertSame('error', $message->status);
        $this->assertNull($message->provider_message_id);
        $this->assertSame('403', $message->error_code);
        $this->assertSame(
            'El bot no puede enviar mensajes a este chat (bloqueado o sin iniciar).',
            $message->error_message
        );
    }

    public function test_send_message_blocked_when_client_has_no_consent(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake();

        $client = Client::factory()->create([
            'consent_status' => 'denied',
            'is_active' => true,
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('consent_denied', $message->status);
    }

    public function test_send_message_blocked_when_chat_id_is_missing(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake();

        $client = Client::factory()->withConsent()->create([
            'phone' => '+34611223344',
            'provider_chat_id' => null,
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('missing_chat_id', $message->status);

        $this->assertDatabaseHas('messages', [
            'client_id' => $client->id,
            'provider' => 'telegram',
            'direction' => 'outgoing',
            'status' => 'missing_chat_id',
        ]);
    }

    public function test_send_message_blocked_when_client_inactive(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake();

        $client = Client::factory()->create([
            'consent_status' => 'approved',
            'is_active' => false,
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        Http::assertNothingSent();
        $this->assertSame('consent_denied', $message->status);
    }

    public function test_send_first_and_second_reminder_use_different_bodies(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fakeSequence()
            ->push(['ok' => true, 'result' => ['message_id' => 100]], 200)
            ->push(['ok' => true, 'result' => ['message_id' => 200]], 200);

        $client = Client::factory()->withConsent()->create([
            'name' => 'Maria',
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
            'usual_order' => '5 botellas',
        ]);

        $first = $this->makeService()->sendFirstReminder($client);
        $second = $this->makeService()->sendSecondReminder($client);

        $this->assertSame('first_reminder', $first->template_name);
        $this->assertSame('second_reminder', $second->template_name);
        $this->assertStringContainsString('5 botellas', $first->body);
        $this->assertStringNotContainsString('5 botellas', $second->body);
    }

    public function test_send_free_text_message_uses_no_template(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 42],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create([
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
        ]);

        $message = $this->makeService()->sendMessage($client, 'Hola, mensaje libre');

        $this->assertSame('sent', $message->status);
        $this->assertNull($message->template_name);
        $this->assertSame('Hola, mensaje libre', $message->body);
        $this->assertSame('42', $message->provider_message_id);
    }

    public function test_api_response_without_message_id_is_recorded_as_error(): void
    {
        config()->set('services.telegram.bot_token', 'test-bot-token');

        Http::fake([
            'api.telegram.org/*' => Http::response([
                'ok' => true,
                'result' => [],
            ], 200),
        ]);

        $client = Client::factory()->withConsent()->create([
            'phone' => '+34611223344',
            'provider_chat_id' => '555111222',
        ]);

        $message = $this->makeService()->sendFirstReminder($client);

        $this->assertSame('error', $message->status);
    }
}
