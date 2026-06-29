<?php

namespace App\Support;

class ReminderStatus
{
    public const PENDING = 'pending';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public const CANCELLED = 'cancelled';

    public const RESPONDED = 'responded';

    public const NO_RESPONSE = 'no_response';

    public const TYPES = [
        'first_reminder',
        'second_reminder',
    ];

    /**
     * Mapea el estado del Message creado por el proveedor al estado
     * persistido en reminder_logs.
     */
    public static function fromMessageStatus(string $messageStatus): string
    {
        return match ($messageStatus) {
            'sent' => self::SENT,
            'delivered' => self::SENT,
            'read' => self::SENT,
            'consent_denied' => self::CANCELLED,
            'pending_credentials' => self::PENDING,
            'missing_chat_id' => self::FAILED,
            'error' => self::FAILED,
            'failed' => self::FAILED,
            default => self::FAILED,
        };
    }
}
