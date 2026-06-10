<?php

namespace App\Services\AI;

use App\Models\Client;

class AIOrderInterpreterService
{
    public function interpret(Client $client, string $message): array
    {
        return [
            'intent' => 'unclear',
            'confidence' => 0,
            'needs_human_review' => true,
            'summary' => 'Interpretacion pendiente de configurar proveedor IA.',
            'interpreted_order' => null,
            'questions_or_warnings' => [
                'AI_API_KEY no configurada o integracion IA no implementada todavia.',
            ],
            'input_context' => [
                'client_name' => $client->name,
                'usual_order' => $client->usual_order,
                'notes' => $client->notes,
            ],
            'input_text' => $message,
        ];
    }
}
