<?php

namespace App\Services\Telegram;

use App\Services\Messaging\MessageStatus;

class TelegramStatusNormalizer
{
    /**
     * Telegram Bot API error codes (HTTP-style).
     *
     * @var array<string, string>
     */
    private const ERROR_CATALOG = [
        '400' => 'Peticion invalida (parametros o chat no encontrado).',
        '401' => 'Token del bot invalido o expirado.',
        '403' => 'El bot no puede enviar mensajes a este chat (bloqueado o sin iniciar).',
        '404' => 'Chat o metodo no encontrado.',
        '409' => 'Conflicto: otro webhook activo o bot reiniciandose.',
        '429' => 'Demasiadas peticiones; reintentar despues.',
        '502' => 'Telegram no disponible; reintentar despues.',
    ];

    public function normalize(?string $raw): string
    {
        if ($raw === null || $raw === '') {
            return MessageStatus::STATUS_UNKNOWN;
        }

        $key = mb_strtolower(trim($raw));

        if (in_array($key, MessageStatus::all(), true)) {
            return $key;
        }

        return MessageStatus::STATUS_UNKNOWN;
    }

    public function errorMessageForCode(int|string|null $code, ?string $description = null): ?string
    {
        if ($code === null) {
            return $description;
        }

        $key = (string) $code;

        return self::ERROR_CATALOG[$key] ?? $description;
    }

    /**
     * @return array<int, string>
     */
    public function allowedStatuses(): array
    {
        return MessageStatus::all();
    }
}
