<?php

namespace App\Services\WhatsApp;

use App\Services\Messaging\MessageStatus;

class WhatsAppStatusNormalizer
{
    /**
     * Meta event names that arrive on the webhook.
     *
     * @var array<int, string>
     */
    private const META_STATUSES = [
        MessageStatus::STATUS_SENT,
        MessageStatus::STATUS_DELIVERED,
        MessageStatus::STATUS_READ,
        MessageStatus::STATUS_FAILED,
    ];

    /**
     * Mapping of internal statuses we persist in the database.
     *
     * @var array<string, string>
     */
    private const STATUS_MAP = [
        MessageStatus::STATUS_SENT => MessageStatus::STATUS_SENT,
        MessageStatus::STATUS_DELIVERED => MessageStatus::STATUS_DELIVERED,
        MessageStatus::STATUS_READ => MessageStatus::STATUS_READ,
        MessageStatus::STATUS_FAILED => MessageStatus::STATUS_FAILED,
        MessageStatus::STATUS_RECEIVED => MessageStatus::STATUS_RECEIVED,
        MessageStatus::STATUS_PENDING_CREDENTIALS => MessageStatus::STATUS_PENDING_CREDENTIALS,
        MessageStatus::STATUS_CONSENT_DENIED => MessageStatus::STATUS_CONSENT_DENIED,
        MessageStatus::STATUS_MISSING_CHAT_ID => MessageStatus::STATUS_MISSING_CHAT_ID,
        MessageStatus::STATUS_ERROR => MessageStatus::STATUS_ERROR,
    ];

    /**
     * @var array<string, string>
     */
    private const ERROR_CATALOG = [
        '130472' => 'Demasiados destinatarios en la solicitud.',
        '131026' => 'Codigo de pais de telefono no admitido.',
        '131031' => 'Numero de telefono no registrado en WhatsApp.',
        '131047' => 'Reintentar envio despues de unos minutos.',
        '131051' => 'Tipo de mensaje no admitido por el destinatario.',
        '131052' => 'La ventana de atencion de 24 horas ha expirado.',
        '131053' => 'Plantilla no aprobada o parametros invalidos.',
    ];

    public function normalize(?string $raw): string
    {
        if ($raw === null) {
            return MessageStatus::STATUS_UNKNOWN;
        }

        $key = mb_strtolower(trim($raw));

        if ($key === '') {
            return MessageStatus::STATUS_UNKNOWN;
        }

        if (array_key_exists($key, self::STATUS_MAP)) {
            return self::STATUS_MAP[$key];
        }

        if (in_array($key, self::META_STATUSES, true)) {
            return $key;
        }

        return MessageStatus::STATUS_UNKNOWN;
    }

    public function errorMessageForCode(int|string|null $code): ?string
    {
        if ($code === null) {
            return null;
        }

        $key = (string) $code;

        return self::ERROR_CATALOG[$key] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public function allowedStatuses(): array
    {
        return MessageStatus::all();
    }
}
