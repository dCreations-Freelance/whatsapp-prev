<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class ProcessIncomingTelegramMessageAction
{
    public function __construct(
        private readonly InterpretIncomingMessageAction $interpret,
    ) {}

    /**
     * @param  array{from: string, chat_id: string, id: string, type: string, body: string, timestamp: ?CarbonImmutable, profile_name: mixed, raw: mixed}  $message
     */
    public function execute(array $message): Message
    {
        $client = $this->findClientByChatId($message['chat_id'] ?? $message['from'] ?? null);

        if ($client === null) {
            Log::warning('Telegram: mensaje recibido de chat_id no vinculado.', [
                'chat_id' => $message['chat_id'] ?? null,
                'message_id' => $message['id'] ?? null,
            ]);
        }

        $record = Message::create([
            'client_id' => $client?->id,
            'provider' => 'telegram',
            'direction' => 'incoming',
            'provider_message_id' => $message['id'] ?? null,
            'message_type' => $message['type'] ?? 'text',
            'body' => $message['body'] ?? null,
            'status' => MessageStatus::STATUS_RECEIVED,
            'received_at' => $message['timestamp'] ?? now(),
        ]);

        if ($client !== null) {
            $client->forceFill(['last_contacted_at' => $message['timestamp'] ?? now()])->save();

            try {
                $this->interpret->execute($client, $record);
            } catch (\Throwable $exception) {
                Log::error('Telegram: error al interpretar mensaje entrante con IA.', [
                    'client_id' => $client->id,
                    'message_id' => $record->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return $record;
    }

    private function findClientByChatId(?string $chatId): ?Client
    {
        if ($chatId === null || trim($chatId) === '') {
            return null;
        }

        return Client::query()
            ->where('provider_chat_id', $chatId)
            ->first();
    }
}
