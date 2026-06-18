<?php

namespace App\Services\Messaging;

class MessageStatus
{
    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_READ = 'read';

    public const STATUS_FAILED = 'failed';

    public const STATUS_RECEIVED = 'received';

    public const STATUS_PENDING_CREDENTIALS = 'pending_credentials';

    public const STATUS_CONSENT_DENIED = 'consent_denied';

    public const STATUS_MISSING_CHAT_ID = 'missing_chat_id';

    public const STATUS_ERROR = 'error';

    public const STATUS_UNKNOWN = 'unknown';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::STATUS_SENT,
            self::STATUS_DELIVERED,
            self::STATUS_READ,
            self::STATUS_FAILED,
            self::STATUS_RECEIVED,
            self::STATUS_PENDING_CREDENTIALS,
            self::STATUS_CONSENT_DENIED,
            self::STATUS_MISSING_CHAT_ID,
            self::STATUS_ERROR,
        ];
    }
}
