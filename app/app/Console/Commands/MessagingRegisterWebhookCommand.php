<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MessagingRegisterWebhookCommand extends Command
{
    protected $signature = 'messaging:register-webhook
        {--provider=telegram : Proveedor de mensajeria (solo telegram)}
        {--url= : URL completa del webhook (por defecto APP_URL + /webhooks/<provider>)}
        {--secret= : Token secreto para validar el webhook (se genera si se omite)}
        {--remove : Elimina el webhook en lugar de registrarlo}';

    protected $description = 'Registra o elimina el webhook de un proveedor de mensajeria.';

    public function handle(): int
    {
        $provider = (string) $this->option('provider');

        if ($provider !== 'telegram') {
            $this->error("Proveedor no soportado: {$provider}. Solo 'telegram' esta disponible.");

            return self::FAILURE;
        }

        $token = (string) config('services.telegram.bot_token');

        if ($token === '') {
            $this->error('TELEGRAM_BOT_TOKEN no esta configurado. Añadelo a .env.');

            return self::FAILURE;
        }

        $apiBase = rtrim((string) config('services.telegram.api_base_url'), '/');

        if ($this->option('remove')) {
            return $this->remove($apiBase, $token);
        }

        $url = (string) ($this->option('url') ?: rtrim((string) config('app.url', env('APP_URL', '')), '/').'/webhooks/telegram');

        if ($url === '' || ! str_starts_with($url, 'http')) {
            $this->error("URL invalida: {$url}. Usa --url=https://tu-dominio/webhooks/telegram");

            return self::FAILURE;
        }

        if (! str_starts_with($url, 'https://')) {
            $this->warn('ATENCION: la URL no usa HTTPS. Telegram solo envia webhooks a HTTPS en produccion.');
        }

        $secret = (string) ($this->option('secret') ?: Str::random(32));

        $this->info("Registrando webhook para {$provider}...");
        $this->line("URL: {$url}");

        $response = Http::asJson()->timeout(15)->post($apiBase.'/bot'.$token.'/setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => ['message'],
        ]);

        $body = $response->json();

        if (! $response->successful() || ! is_array($body) || ($body['ok'] ?? false) !== true) {
            $this->error('Telegram devolvio un error:');
            $this->line(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        }

        $this->info('Webhook registrado correctamente.');
        $this->line('Respuesta de Telegram: '.json_encode($body, JSON_UNESCAPED_UNICODE));

        if ($this->option('secret') === null) {
            $this->newLine();
            $this->warn('Anade esta linea a tu .env para que el webhook valide el secret:');
            $this->line("TELEGRAM_WEBHOOK_SECRET={$secret}");
        }

        return self::SUCCESS;
    }

    private function remove(string $apiBase, string $token): int
    {
        $this->info('Eliminando webhook de Telegram...');

        $response = Http::timeout(15)->post($apiBase.'/bot'.$token.'/deleteWebhook');

        $body = $response->json();

        if (! $response->successful() || ! is_array($body) || ($body['ok'] ?? false) !== true) {
            $this->error('Telegram devolvio un error:');
            $this->line(json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return self::FAILURE;
        }

        $this->info('Webhook eliminado correctamente.');
        $this->line('Respuesta: '.json_encode($body, JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
