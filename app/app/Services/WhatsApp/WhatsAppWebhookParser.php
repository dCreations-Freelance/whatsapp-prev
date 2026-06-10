<?php

namespace App\Services\WhatsApp;

class WhatsAppWebhookParser
{
    public function parse(array $payload): array
    {
        return [
            'raw_payload' => $payload,
            'events' => [],
        ];
    }
}
