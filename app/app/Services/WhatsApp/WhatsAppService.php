<?php

namespace App\Services\WhatsApp;

use App\Models\Client;

class WhatsAppService
{
    public function sendFirstReminder(Client $client): array
    {
        return $this->placeholderResponse($client, 'first_reminder');
    }

    public function sendSecondReminder(Client $client): array
    {
        return $this->placeholderResponse($client, 'second_reminder');
    }

    private function placeholderResponse(Client $client, string $template): array
    {
        return [
            'client_id' => $client->id,
            'template_name' => $template,
            'status' => 'pending_credentials',
            'whatsapp_message_id' => null,
        ];
    }
}
