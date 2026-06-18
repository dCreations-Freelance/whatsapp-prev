<?php

namespace Tests\Feature;

use App\Contracts\MessagingService;
use App\Services\Telegram\TelegramService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingProviderBindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_provider_is_whatsapp(): void
    {
        config()->set('services.messaging.default_provider', 'whatsapp');

        $service = $this->app->make(MessagingService::class);

        $this->assertInstanceOf(WhatsAppService::class, $service);
        $this->assertSame('whatsapp', $service->name());
    }

    public function test_telegram_provider_returns_telegram_service(): void
    {
        config()->set('services.messaging.default_provider', 'telegram');

        $service = $this->app->make(MessagingService::class);

        $this->assertInstanceOf(TelegramService::class, $service);
        $this->assertSame('telegram', $service->name());
    }

    public function test_unknown_provider_falls_back_to_whatsapp(): void
    {
        config()->set('services.messaging.default_provider', 'unknown');

        $service = $this->app->make(MessagingService::class);

        $this->assertInstanceOf(WhatsAppService::class, $service);
    }
}
