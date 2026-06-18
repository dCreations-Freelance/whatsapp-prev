<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

class ProcessIncomingWhatsAppMessageAction
{
    /**
     * @param  array{from: string, id: string, type: string, body: string, timestamp: ?CarbonImmutable, profile_name: mixed, raw: mixed}  $message
     */
    public function execute(array $message): Message
    {
        $client = $this->findClientByPhone($message['from'] ?? null);

        if ($client === null) {
            Log::warning('WhatsApp: mensaje recibido de telefono no registrado.', [
                'from' => $message['from'] ?? null,
                'provider_message_id' => $message['id'] ?? null,
            ]);
        }

        $record = Message::create([
            'client_id' => $client?->id,
            'provider' => 'whatsapp',
            'direction' => 'incoming',
            'provider_message_id' => $message['id'] ?? null,
            'message_type' => $message['type'] ?? 'text',
            'body' => $message['body'] ?? null,
            'status' => MessageStatus::STATUS_RECEIVED,
            'received_at' => $message['timestamp'] ?? now(),
        ]);

        if ($client !== null) {
            $client->forceFill(['last_contacted_at' => $message['timestamp'] ?? now()])->save();
        }

        return $record;
    }

    private function findClientByPhone(?string $phone): ?Client
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $candidate = PhoneNumber::normalize($phone);

        if ($candidate === null) {
            return null;
        }

        $clients = Client::query()->get(['id', 'phone']);

        foreach ($clients as $client) {
            if (PhoneNumber::matches($candidate, $client->phone)) {
                return $client;
            }
        }

        return null;
    }
}
