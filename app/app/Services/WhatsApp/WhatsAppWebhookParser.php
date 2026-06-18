<?php

namespace App\Services\WhatsApp;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookParser
{
    public function __construct(private readonly WhatsAppStatusNormalizer $normalizer) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{raw_payload: array<string, mixed>, incoming_messages: array<int, array<string, mixed>>, status_updates: array<int, array<string, mixed>>}
     */
    public function parse(array $payload): array
    {
        $incoming = [];
        $statuses = [];

        $entries = $payload['entry'] ?? [];

        if (! is_array($entries)) {
            return [
                'raw_payload' => $payload,
                'incoming_messages' => [],
                'status_updates' => [],
            ];
        }

        foreach ($entries as $entry) {
            $changes = $entry['changes'] ?? [];

            if (! is_array($changes)) {
                continue;
            }

            foreach ($changes as $change) {
                $value = $change['value'] ?? null;

                if (! is_array($value)) {
                    continue;
                }

                $profileByPhone = $this->extractProfilesByPhone($value);

                foreach ($this->extractIncomingMessages($value, $profileByPhone) as $message) {
                    $incoming[] = $message;
                }

                foreach ($this->extractStatusUpdates($value) as $status) {
                    $statuses[] = $status;
                }
            }
        }

        if ($incoming === [] && $statuses === []) {
            Log::warning('WhatsApp: payload de webhook sin estructura esperada.', [
                'keys' => array_keys($payload),
            ]);
        }

        return [
            'raw_payload' => $payload,
            'incoming_messages' => $incoming,
            'status_updates' => $statuses,
        ];
    }

    /**
     * @param  array<string, mixed>  $value
     * @param  array<string, string|null>  $profileByPhone
     * @return array<int, array<string, mixed>>
     */
    private function extractIncomingMessages(array $value, array $profileByPhone = []): array
    {
        $messages = $value['messages'] ?? [];

        if (! is_array($messages)) {
            return [];
        }

        $result = [];

        foreach ($messages as $message) {
            if (! is_array($message) || ($message['type'] ?? null) !== 'text') {
                continue;
            }

            $text = $message['text']['body'] ?? null;

            if (! is_string($text) || trim($text) === '') {
                continue;
            }

            $from = (string) ($message['from'] ?? '');

            $result[] = [
                'from' => $from,
                'id' => (string) ($message['id'] ?? ''),
                'type' => 'text',
                'body' => $text,
                'timestamp' => $this->toCarbon($message['timestamp'] ?? null),
                'profile_name' => $profileByPhone[$from] ?? null,
                'raw' => $message,
            ];
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<string, string|null>
     */
    private function extractProfilesByPhone(array $value): array
    {
        $contacts = $value['contacts'] ?? [];

        if (! is_array($contacts)) {
            return [];
        }

        $map = [];

        foreach ($contacts as $contact) {
            if (! is_array($contact)) {
                continue;
            }

            $phone = $contact['wa_id'] ?? null;
            $name = $contact['profile']['name'] ?? null;

            if (! is_string($phone) || $phone === '') {
                continue;
            }

            $map[$phone] = is_string($name) ? $name : null;
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $value
     * @return array<int, array<string, mixed>>
     */
    private function extractStatusUpdates(array $value): array
    {
        $statuses = $value['statuses'] ?? [];

        if (! is_array($statuses)) {
            return [];
        }

        $result = [];

        foreach ($statuses as $status) {
            if (! is_array($status)) {
                continue;
            }

            $result[] = [
                'message_id' => (string) ($status['id'] ?? ''),
                'status' => $this->normalizer->normalize($status['status'] ?? null),
                'timestamp' => $this->toCarbon($status['timestamp'] ?? null),
                'recipient_id' => $status['recipient_id'] ?? null,
                'error_code' => $status['errors'][0]['code'] ?? null,
                'error_message' => $status['errors'][0]['message'] ?? null,
                'raw' => $status,
            ];
        }

        return $result;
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
