<?php

namespace App\Services\WhatsApp;

use App\Contracts\MessagingService;
use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class WhatsAppService implements MessagingService
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly WhatsAppStatusNormalizer $normalizer,
    ) {}

    public function name(): string
    {
        return 'whatsapp';
    }

    public function hasRealCredentials(): bool
    {
        return filled(config('services.whatsapp.access_token'))
            && filled(config('services.whatsapp.phone_number_id'));
    }

    public function defaultChatId(Client $client): ?string
    {
        $digits = PhoneNumber::digits($client->phone);

        return $digits;
    }

    public function sendMessage(Client $client, string $text): Message
    {
        return $this->dispatchTemplate($client, $text, null);
    }

    public function sendFirstReminder(Client $client): Message
    {
        $template = (string) config('services.whatsapp.templates.first_reminder');

        return $this->dispatchTemplate($client, $this->renderBody($client, $template), $template);
    }

    public function sendSecondReminder(Client $client): Message
    {
        $template = (string) config('services.whatsapp.templates.second_reminder');

        return $this->dispatchTemplate($client, $this->renderBody($client, $template), $template);
    }

    private function dispatchTemplate(Client $client, string $body, ?string $template): Message
    {
        if (! $client->is_active || $client->consent_status !== 'approved') {
            Log::warning('WhatsApp: envio bloqueado por falta de consentimiento.', [
                'client_id' => $client->id,
                'consent_status' => $client->consent_status,
                'is_active' => $client->is_active,
            ]);

            return $this->recordOutgoing(
                $client,
                $body,
                null,
                MessageStatus::STATUS_CONSENT_DENIED,
                null,
                'Cliente sin consentimiento aprobado.',
                $template
            );
        }

        if (! $this->hasRealCredentials()) {
            Log::info('WhatsApp: credenciales no configuradas, registro en modo pendiente.', [
                'client_id' => $client->id,
                'template' => $template,
            ]);

            return $this->recordOutgoing(
                $client,
                $body,
                null,
                MessageStatus::STATUS_PENDING_CREDENTIALS,
                null,
                null,
                $template
            );
        }

        $payload = $this->buildTemplatePayload($client, $body, $template);
        $url = $this->buildMessagesUrl();

        try {
            $response = $this->http
                ->withToken((string) config('services.whatsapp.access_token'))
                ->acceptJson()
                ->asJson()
                ->timeout(10)
                ->post($url, $payload)
                ->throw();
        } catch (RequestException $exception) {
            return $this->handleApiFailure($client, $body, $exception, $template);
        }

        $messageId = data_get($response->json(), 'messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            return $this->handleApiFailure(
                $client,
                $body,
                null,
                'Respuesta de WhatsApp sin messages[0].id',
                $template
            );
        }

        return $this->recordOutgoing(
            $client,
            $body,
            $messageId,
            MessageStatus::STATUS_SENT,
            null,
            null,
            $template
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTemplatePayload(Client $client, string $body, ?string $template): array
    {
        $language = (string) config('services.whatsapp.template_language');

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->extractDigits($client->phone),
            'type' => $template !== null ? 'template' : 'text',
        ];

        if ($template !== null) {
            $payload['template'] = [
                'name' => $template,
                'language' => [
                    'code' => $language,
                ],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => $client->name],
                            ['type' => 'text', 'text' => $client->usual_order ?? ''],
                        ],
                    ],
                ],
            ];
        } else {
            $payload['text'] = ['body' => $body];
        }

        return $payload;
    }

    private function buildMessagesUrl(): string
    {
        $base = rtrim((string) config('services.whatsapp.api_base_url'), '/');
        $version = ltrim((string) config('services.whatsapp.api_version'), '/');
        $phoneId = (string) config('services.whatsapp.phone_number_id');

        return $base.'/'.$version.'/'.$phoneId.'/messages';
    }

    private function renderBody(Client $client, string $template): string
    {
        $name = $client->name;
        $order = $client->usual_order ?? '';

        if ($template === (string) config('services.whatsapp.templates.first_reminder')) {
            return "Hola {$name}, te recordamos tu pedido habitual para hoy:\n\n{$order}\n\n¿Quieres confirmarlo o hacer algún cambio?";
        }

        if ($template === (string) config('services.whatsapp.templates.second_reminder')) {
            return "Hola {$name}, solo queríamos recordarte el pedido de hoy.\n¿Lo mantenemos como de costumbre o necesitas modificar algo?";
        }

        return "Hola {$name}, mensaje de WhatsApp.";
    }

    private function extractDigits(?string $phone): string
    {
        if ($phone === null) {
            throw new RuntimeException('El cliente no tiene telefono.');
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            throw new RuntimeException('El telefono del cliente no contiene digitos validos.');
        }

        return $digits;
    }

    private function handleApiFailure(
        Client $client,
        string $body,
        ?RequestException $exception,
        ?string $template,
        ?string $fallbackMessage = null,
        ?int $fallbackCode = null,
    ): Message {
        $statusCode = $exception?->response?->status();
        $errorBody = $exception?->response?->json();
        $errorCode = $errorBody['error']['code'] ?? $fallbackCode;
        $errorTitle = $errorBody['error']['message'] ?? $fallbackMessage ?? 'Error desconocido al enviar a WhatsApp.';

        $humanMessage = $this->normalizer->errorMessageForCode($errorCode) ?? $errorTitle;

        Log::error('WhatsApp: fallo al enviar plantilla.', [
            'client_id' => $client->id,
            'template' => $template,
            'http_status' => $statusCode,
            'error_code' => $errorCode,
            'error_message' => $humanMessage,
        ]);

        return $this->recordOutgoing(
            $client,
            $body,
            null,
            MessageStatus::STATUS_ERROR,
            $errorCode !== null ? (string) $errorCode : null,
            $humanMessage,
            $template
        );
    }

    private function recordOutgoing(
        Client $client,
        string $body,
        ?string $providerMessageId,
        string $status,
        int|string|null $errorCode,
        ?string $errorMessage,
        ?string $template,
    ): Message {
        $payload = [
            'client_id' => $client->id,
            'provider' => $this->name(),
            'direction' => 'outgoing',
            'provider_message_id' => $providerMessageId,
            'message_type' => $template !== null ? 'template' : 'text',
            'template_name' => $template,
            'body' => $body,
            'status' => $status,
            'error_code' => $errorCode !== null ? (string) $errorCode : null,
            'error_message' => $errorMessage,
        ];

        if ($status === MessageStatus::STATUS_SENT) {
            $payload['sent_at'] = now();
        }

        return Message::create($payload);
    }
}
