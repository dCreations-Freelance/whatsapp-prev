<?php

namespace App\Actions;

use App\Models\Client;
use App\Models\WhatsAppMessage;

class ProcessIncomingWhatsAppMessageAction
{
    public function execute(Client $client, string $body, ?string $whatsappMessageId = null): WhatsAppMessage
    {
        return WhatsAppMessage::create([
            'client_id' => $client->id,
            'direction' => 'incoming',
            'whatsapp_message_id' => $whatsappMessageId,
            'message_type' => 'text',
            'body' => $body,
            'status' => 'received',
            'received_at' => now(),
        ]);
    }
}
