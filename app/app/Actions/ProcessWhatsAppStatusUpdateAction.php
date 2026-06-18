<?php

namespace App\Actions;

use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppStatusNormalizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class ProcessWhatsAppStatusUpdateAction
{
    public function __construct(private readonly WhatsAppStatusNormalizer $normalizer) {}

    /**
     * @param  array{message_id: string, status: string, timestamp: ?CarbonImmutable, recipient_id: mixed, error_code: mixed, error_message: mixed, raw: mixed}  $update
     */
    public function execute(array $update): bool
    {
        $messageId = $update['message_id'] ?? '';

        if ($messageId === '') {
            return false;
        }

        /** @var WhatsAppMessage|null $message */
        $message = WhatsAppMessage::query()
            ->where('whatsapp_message_id', $messageId)
            ->first();

        if ($message === null) {
            Log::info('WhatsApp: status update para mensaje no registrado.', [
                'whatsapp_message_id' => $messageId,
                'status' => $update['status'] ?? null,
            ]);

            return false;
        }

        $status = $update['status'] ?? $this->normalizer::STATUS_UNKNOWN;
        $timestamp = $update['timestamp'] ?? null;

        $changes = [];

        switch ($status) {
            case $this->normalizer::STATUS_DELIVERED:
                $changes['status'] = $status;
                if ($message->delivered_at === null && $timestamp !== null) {
                    $changes['delivered_at'] = $timestamp;
                }
                break;

            case $this->normalizer::STATUS_READ:
                $changes['status'] = $status;
                if ($message->read_at === null && $timestamp !== null) {
                    $changes['read_at'] = $timestamp;
                }
                if ($message->delivered_at === null && $timestamp !== null) {
                    $changes['delivered_at'] = $timestamp;
                }
                break;

            case $this->normalizer::STATUS_FAILED:
                $changes['status'] = $this->normalizer::STATUS_ERROR;
                $changes['error_code'] = $update['error_code'] !== null ? (string) $update['error_code'] : null;
                $human = $update['error_message'] ?? null;
                $human = $this->normalizer->errorMessageForCode($update['error_code']) ?? $human;
                $changes['error_message'] = $human;
                break;

            case $this->normalizer::STATUS_SENT:
                $changes['status'] = $status;
                if ($message->sent_at === null && $timestamp !== null) {
                    $changes['sent_at'] = $timestamp;
                }
                break;

            default:
                $changes['status'] = $status;
                break;
        }

        $message->fill($changes);
        $message->save();

        return true;
    }
}
