<?php

namespace App\Services\WhatsApp;

class WhatsAppStatusNormalizer
{
    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_READ = 'read';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_PENDING_CREDENTIALS = 'pending_credentials';

    public const STATUS_CONSENT_DENIED = 'consent_denied';

    public const STATUS_ERROR = 'error';

    public const STATUS_UNKNOWN = 'unknown';

    /**
     * Meta event names that arrive on the webhook.
     *
     * @var array<int, string>
     */
    private const META_STATUSES = [
        self::STATUS_SENT,
        self::STATUS_DELIVERED,
        self::STATUS_READ,
        self::STATUS_FAILED,
    ];

    /**
     * Mapping of internal statuses we persist in the database.
     *
     * @var array<string, string>
     */
    private const STATUS_MAP = [
        self::STATUS_SENT => self::STATUS_SENT,
        self::STATUS_DELIVERED => self::STATUS_DELIVERED,
        self::STATUS_READ => self::STATUS_READ,
        self::STATUS_FAILED => self::STATUS_FAILED,
        self::STATUS_RECEIVED => self::STATUS_RECEIVED,
        self::STATUS_PENDING_CREDENTIALS => self::STATUS_PENDING_CREDENTIALS,
        self::STATUS_CONSENT_DENIED => self::STATUS_CONSENT_DENIED,
        self::STATUS_ERROR => self::STATUS_ERROR,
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
            return self::STATUS_UNKNOWN;
        }

        $key = mb_strtolower(trim($raw));

        if ($key === '') {
            return self::STATUS_UNKNOWN;
        }

        if (array_key_exists($key, self::STATUS_MAP)) {
            return self::STATUS_MAP[$key];
        }

        if (in_array($key, self::META_STATUSES, true)) {
            return $key;
        }

        return self::STATUS_UNKNOWN;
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
        return array_values(self::STATUS_MAP);
    }
}
