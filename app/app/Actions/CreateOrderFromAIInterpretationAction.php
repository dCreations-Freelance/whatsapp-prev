<?php

namespace App\Actions;

use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Order;

class CreateOrderFromAIInterpretationAction
{
    public function execute(Client $client, string $originalMessage, array $interpretation): Order
    {
        $order = Order::create([
            'client_id' => $client->id,
            'status' => 'pending_review',
            'source' => 'whatsapp',
            'original_message' => $originalMessage,
            'ai_summary' => $interpretation['summary'] ?? null,
            'interpreted_order' => $interpretation['interpreted_order'] ?? null,
            'final_order' => null,
        ]);

        AIInterpretation::create([
            'order_id' => $order->id,
            'client_id' => $client->id,
            'input_context' => $interpretation['input_context'] ?? null,
            'input_text' => $originalMessage,
            'output_json' => $interpretation,
            'raw_response' => $interpretation['raw_response'] ?? null,
            'intent' => $interpretation['intent'] ?? 'unclear',
            'confidence' => $interpretation['confidence'] ?? null,
            'needs_human_review' => $interpretation['needs_human_review'] ?? true,
            'warnings' => $interpretation['questions_or_warnings'] ?? [],
        ]);

        return $order;
    }
}
