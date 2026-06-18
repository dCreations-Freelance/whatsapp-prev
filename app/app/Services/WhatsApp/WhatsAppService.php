<?php

namespace App\Services\WhatsApp;

use App\Models\Client;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class WhatsAppService
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly WhatsAppStatusNormalizer $normalizer,
    ) {}

    /**
     * @return array{client_id: int|null, template_name: string, status: string, whatsapp_message_id: string|null}
     */
    public function sendFirstReminder(Client $client): array
    {
        $template = (string) config('services.whatsapp.templates.first_reminder');

        return $this->sendTemplate($client, $template);
    }

    /**
     * @return array{client_id: int|null, template_name: string, status: string, whatsapp_message_id: string|null}
     */
    public function sendSecondReminder(Client $client): array
    {
        $template = (string) config('services.whatsapp.templates.second_reminder');

        return $this->sendTemplate($client, $template);
    }

    public function hasRealCredentials(): bool
    {
        return filled(config('services.whatsapp.access_token'))
            && filled(config('services.whatsapp.phone_number_id'));
    }

    /**
     * @return array{client_id: int|null, template_name: string, status: string, whatsapp_message_id: string|null}
     */
    private function sendTemplate(Client $client, string $template): array
    {
        if (! $client->is_active || $client->consent_status !== 'approved') {
            Log::warning('WhatsApp: envio bloqueado por falta de consentimiento.', [
                'client_id' => $client->id,
                'consent_status' => $client->consent_status,
                'is_active' => $client->is_active,
            ]);

            $this->recordOutgoing(
                $client,
                $template,
                $this->renderBody($client, $template),
                null,
                $this->normalizer::STATUS_CONSENT_DENIED,
                null,
                'Cliente sin consentimiento aprobado.'
            );

            return [
                'client_id' => $client->id,
                'template_name' => $template,
                'status' => $this->normalizer::STATUS_CONSENT_DENIED,
                'whatsapp_message_id' => null,
            ];
        }

        $body = $this->renderBody($client, $template);

        if (! $this->hasRealCredentials()) {
            Log::info('WhatsApp: credenciales no configuradas, registro en modo pendiente.', [
                'client_id' => $client->id,
                'template' => $template,
            ]);

            $this->recordOutgoing(
                $client,
                $template,
                $body,
                null,
                $this->normalizer::STATUS_PENDING_CREDENTIALS,
                null,
                null
            );

            return [
                'client_id' => $client->id,
                'template_name' => $template,
                'status' => $this->normalizer::STATUS_PENDING_CREDENTIALS,
                'whatsapp_message_id' => null,
            ];
        }

        $payload = $this->buildTemplatePayload($client, $template);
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
            return $this->handleApiFailure($client, $template, $body, $exception);
        }

        $messageId = data_get($response->json(), 'messages.0.id');

        if (! is_string($messageId) || $messageId === '') {
            return $this->handleApiFailure(
                $client,
                $template,
                $body,
                null,
                'Respuesta de WhatsApp sin messages[0].id',
                null
            );
        }

        $message = $this->recordOutgoing(
            $client,
            $template,
            $body,
            $messageId,
            $this->normalizer::STATUS_SENT,
            null,
            null
        );

        return [
            'client_id' => $client->id,
            'template_name' => $template,
            'status' => $message->status,
            'whatsapp_message_id' => $message->whatsapp_message_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTemplatePayload(Client $client, string $template): array
    {
        $language = (string) config('services.whatsapp.template_language');

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->extractDigits($client->phone),
            'type' => 'template',
            'template' => [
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
            ],
        ];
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

    /**
     * @return array{client_id: int|null, template_name: string, status: string, whatsapp_message_id: string|null}
     */
    private function handleApiFailure(
        Client $client,
        string $template,
        string $body,
        ?RequestException $exception,
        ?string $fallbackMessage = null,
        ?int $fallbackCode = null,
    ): array {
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

        $this->recordOutgoing(
            $client,
            $template,
            $body,
            null,
            $this->normalizer::STATUS_ERROR,
            $errorCode,
            $humanMessage
        );

        return [
            'client_id' => $client->id,
            'template_name' => $template,
            'status' => $this->normalizer::STATUS_ERROR,
            'whatsapp_message_id' => null,
        ];
    }

    private function recordOutgoing(
        Client $client,
        string $template,
        string $body,
        ?string $whatsappMessageId,
        string $status,
        int|string|null $errorCode,
        ?string $errorMessage,
    ): WhatsAppMessage {
        $payload = [
            'client_id' => $client->id,
            'direction' => 'outgoing',
            'whatsapp_message_id' => $whatsappMessageId,
            'message_type' => 'template',
            'template_name' => $template,
            'body' => $body,
            'status' => $status,
            'error_code' => $errorCode !== null ? (string) $errorCode : null,
            'error_message' => $errorMessage,
        ];

        if ($status === $this->normalizer::STATUS_SENT) {
            $payload['sent_at'] = now();
        }

        return WhatsAppMessage::create($payload);
    }
}
