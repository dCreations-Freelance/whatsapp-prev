<?php

namespace App\Services\Telegram;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;

class TelegramService implements MessagingService
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly TelegramStatusNormalizer $normalizer,
    ) {}

    public function name(): string
    {
        return 'telegram';
    }

    public function hasRealCredentials(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    public function defaultChatId(Client $client): ?string
    {
        return $client->provider_chat_id;
    }

    public function sendMessage(Client $client, string $text): Message
    {
        return $this->dispatch($client, $text, null);
    }

    public function sendFirstReminder(Client $client): Message
    {
        return $this->dispatch($client, $this->renderBody($client, 'first_reminder'), 'first_reminder');
    }

    public function sendSecondReminder(Client $client): Message
    {
        return $this->dispatch($client, $this->renderBody($client, 'second_reminder'), 'second_reminder');
    }

    private function dispatch(Client $client, string $text, ?string $template): Message
    {
        if (! $client->is_active || $client->consent_status !== 'approved') {
            Log::warning('Telegram: envio bloqueado por falta de consentimiento.', [
                'client_id' => $client->id,
                'consent_status' => $client->consent_status,
                'is_active' => $client->is_active,
            ]);

            return $this->recordOutgoing(
                $client,
                $text,
                null,
                MessageStatus::STATUS_CONSENT_DENIED,
                null,
                'Cliente sin consentimiento aprobado.',
                $template
            );
        }

        $chatId = $client->provider_chat_id;

        if ($chatId === null || trim($chatId) === '') {
            Log::warning('Telegram: envio bloqueado por falta de provider_chat_id.', [
                'client_id' => $client->id,
            ]);

            return $this->recordOutgoing(
                $client,
                $text,
                null,
                MessageStatus::STATUS_MISSING_CHAT_ID,
                null,
                'Cliente sin chat_id vinculado.',
                $template
            );
        }

        if (! $this->hasRealCredentials()) {
            Log::info('Telegram: credenciales no configuradas, registro en modo pendiente.', [
                'client_id' => $client->id,
            ]);

            return $this->recordOutgoing(
                $client,
                $text,
                null,
                MessageStatus::STATUS_PENDING_CREDENTIALS,
                null,
                null,
                $template
            );
        }

        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        $parseMode = (string) config('services.telegram.parse_mode');

        if ($parseMode !== '') {
            $payload['parse_mode'] = $parseMode;
        }

        $url = $this->buildSendMessageUrl();

        try {
            $response = $this->http
                ->asJson()
                ->timeout(10)
                ->post($url, $payload)
                ->throw();
        } catch (RequestException $exception) {
            return $this->handleApiFailure($client, $text, $exception, $template);
        }

        if ($response->json('ok') !== true) {
            return $this->handleApiFailure(
                $client,
                $text,
                null,
                'Respuesta de Telegram sin ok=true',
                $template
            );
        }

        $messageId = $response->json('result.message_id');

        if ($messageId === null) {
            return $this->handleApiFailure(
                $client,
                $text,
                null,
                'Respuesta de Telegram sin message_id',
                $template
            );
        }

        return $this->recordOutgoing(
            $client,
            $text,
            (string) $messageId,
            MessageStatus::STATUS_SENT,
            null,
            null,
            $template
        );
    }

    private function buildSendMessageUrl(): string
    {
        $base = rtrim((string) config('services.telegram.api_base_url'), '/');
        $token = (string) config('services.telegram.bot_token');

        return $base.'/bot'.$token.'/sendMessage';
    }

    private function renderBody(Client $client, string $template): string
    {
        $name = $client->name;
        $order = $client->usual_order ?? '';

        if ($template === 'first_reminder') {
            return "Hola {$name}, te recordamos tu pedido habitual para hoy:\n\n{$order}\n\n¿Quieres confirmarlo o hacer algún cambio?";
        }

        if ($template === 'second_reminder') {
            return "Hola {$name}, solo queríamos recordarte el pedido de hoy.\n¿Lo mantenemos como de costumbre o necesitas modificar algo?";
        }

        return "Hola {$name}, mensaje del sistema de preventa.";
    }

    private function handleApiFailure(
        Client $client,
        string $body,
        ?RequestException $exception,
        ?string $template,
        ?string $fallbackMessage = null,
    ): Message {
        $statusCode = $exception?->response?->status();
        $errorBody = $exception?->response?->json();
        $apiErrorCode = $errorBody['error_code'] ?? $statusCode;
        $apiDescription = $errorBody['description'] ?? $fallbackMessage ?? 'Error desconocido al enviar a Telegram.';

        $humanMessage = $this->normalizer->errorMessageForCode($apiErrorCode, $apiDescription);

        Log::error('Telegram: fallo al enviar mensaje.', [
            'client_id' => $client->id,
            'http_status' => $statusCode,
            'error_code' => $apiErrorCode,
            'error_message' => $humanMessage,
        ]);

        return $this->recordOutgoing(
            $client,
            $body,
            null,
            MessageStatus::STATUS_ERROR,
            $apiErrorCode !== null ? (string) $apiErrorCode : null,
            $humanMessage,
            $template
        );
    }

    private function recordOutgoing(
        Client $client,
        string $body,
        ?string $providerMessageId,
        string $status,
        ?string $errorCode,
        ?string $errorMessage,
        ?string $template,
    ): Message {
        $payload = [
            'client_id' => $client->id,
            'provider' => $this->name(),
            'direction' => 'outgoing',
            'provider_message_id' => $providerMessageId,
            'message_type' => 'text',
            'template_name' => $template,
            'body' => $body,
            'status' => $status,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
        ];

        if ($status === MessageStatus::STATUS_SENT) {
            $payload['sent_at'] = now();
        }

        return Message::create($payload);
    }
}
