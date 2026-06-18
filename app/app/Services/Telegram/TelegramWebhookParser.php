<?php

namespace App\Services\Telegram;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class TelegramWebhookParser
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{raw_payload: array<string, mixed>, incoming_messages: array<int, array<string, mixed>>}
     */
    public function parse(array $payload): array
    {
        $incoming = [];

        $message = $payload['message'] ?? $payload['edited_message'] ?? null;

        if (! is_array($message)) {
            Log::warning('Telegram: payload de webhook sin message.', [
                'keys' => array_keys($payload),
            ]);

            return [
                'raw_payload' => $payload,
                'incoming_messages' => [],
            ];
        }

        $text = $message['text'] ?? null;

        if (! is_string($text) || trim($text) === '') {
            Log::info('Telegram: update sin texto, ignorado.', [
                'message_id' => $message['message_id'] ?? null,
            ]);

            return [
                'raw_payload' => $payload,
                'incoming_messages' => [],
            ];
        }

        $chat = $message['chat'] ?? [];
        $from = $message['from'] ?? [];

        $chatId = isset($chat['id']) ? (string) $chat['id'] : '';
        $fromId = isset($from['id']) ? (string) $from['id'] : $chatId;

        $incoming[] = [
            'from' => $fromId,
            'chat_id' => $chatId,
            'id' => isset($message['message_id']) ? (string) $message['message_id'] : '',
            'type' => 'text',
            'body' => $text,
            'timestamp' => $this->toCarbon($message['date'] ?? null),
            'profile_name' => $from['first_name'] ?? $from['username'] ?? null,
            'raw' => $message,
        ];

        return [
            'raw_payload' => $payload,
            'incoming_messages' => $incoming,
        ];
    }

    private function toCarbon(mixed $timestamp): ?CarbonImmutable
    {
        if ($timestamp === null || $timestamp === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromTimestamp((int) $timestamp);
        } catch (\Throwable) {
            return null;
        }
    }
}
