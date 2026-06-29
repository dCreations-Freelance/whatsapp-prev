<?php

namespace App\Providers;

use App\Contracts\MessagingService;
use App\Models\Message;
use App\Observers\MessageObserver;
use App\Services\AI\Contracts\AiClient;
use App\Services\AI\OpenAiCompatibleClient;
use App\Services\Telegram\TelegramService;
use App\Services\WhatsApp\WhatsAppService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MessagingService::class, function ($app) {
            $provider = (string) config('services.messaging.default_provider', 'whatsapp');

            return match ($provider) {
                'telegram' => $app->make(TelegramService::class),
                default => $app->make(WhatsAppService::class),
            };
        });

        $this->app->singleton(AiClient::class, function ($app) {
            return $app->make(OpenAiCompatibleClient::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Message::observe(MessageObserver::class);
    }
}
