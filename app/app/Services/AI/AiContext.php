<?php

namespace App\Services\AI;

use App\Models\Client;

class AiContext
{
    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function __construct(
        public readonly Client $client,
        public readonly string $incomingMessage,
        public readonly array $history = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'client_name' => $this->client->name,
            'usual_order' => $this->client->usual_order,
            'notes' => $this->client->notes,
            'visit_day' => $this->client->visit_day,
            'incoming_message' => $this->incomingMessage,
            'history' => $this->history,
        ];
    }
}
