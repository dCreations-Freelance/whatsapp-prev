<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MessagingRegisterWebhookCommandTest extends TestCase
{
    public function test_fails_without_bot_token(): void
    {
        config()->set('services.telegram.bot_token', null);
        config()->set('app.url', 'https://example.test');

        $this->artisan('messaging:register-webhook', ['--provider' => 'telegram'])
            ->expectsOutputToContain('TELEGRAM_BOT_TOKEN no esta configurado')
            ->assertFailed();
    }

    public function test_registers_webhook_with_generated_secret(): void
    {
        config()->set('services.telegram.bot_token', 'TEST-TOKEN');
        config()->set('app.url', 'https://example.test');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true, 'description' => 'Webhook is set'], 200),
        ]);

        $this->artisan('messaging:register-webhook', ['--provider' => 'telegram'])
            ->expectsOutputToContain('Webhook registrado correctamente')
            ->expectsOutputToContain('TELEGRAM_WEBHOOK_SECRET=')
            ->assertSuccessful();

        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.telegram.org/botTEST-TOKEN/setWebhook') {
                return false;
            }

            $body = $request->data();

            return $body['url'] === 'https://example.test/webhooks/telegram'
                && $body['secret_token'] !== ''
                && $body['allowed_updates'] === ['message'];
        });
    }

    public function test_uses_provided_secret(): void
    {
        config()->set('services.telegram.bot_token', 'TEST-TOKEN');
        config()->set('app.url', 'https://example.test');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true], 200),
        ]);

        $this->artisan('messaging:register-webhook', [
            '--provider' => 'telegram',
            '--secret' => 'my-fixed-secret',
        ])
            ->expectsOutputToContain('Webhook registrado correctamente')
            ->doesntExpectOutputToContain('TELEGRAM_WEBHOOK_SECRET=')
            ->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->data()['secret_token'] === 'my-fixed-secret';
        });
    }

    public function test_uses_provided_url(): void
    {
        config()->set('services.telegram.bot_token', 'TEST-TOKEN');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true], 200),
        ]);

        $this->artisan('messaging:register-webhook', [
            '--provider' => 'telegram',
            '--url' => 'https://my-tunnel.example.dev/webhooks/telegram',
            '--secret' => 'abc',
        ])->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->data()['url'] === 'https://my-tunnel.example.dev/webhooks/telegram';
        });
    }

    public function test_remove_calls_delete_webhook(): void
    {
        config()->set('services.telegram.bot_token', 'TEST-TOKEN');

        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true], 200),
        ]);

        $this->artisan('messaging:register-webhook', [
            '--provider' => 'telegram',
            '--remove' => true,
        ])
            ->expectsOutputToContain('Webhook eliminado correctamente')
            ->assertSuccessful();

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.telegram.org/botTEST-TOKEN/deleteWebhook';
        });
    }

    public function test_fails_for_unsupported_provider(): void
    {
        $this->artisan('messaging:register-webhook', ['--provider' => 'sms'])
            ->expectsOutputToContain('Proveedor no soportado')
            ->assertFailed();
    }
}
