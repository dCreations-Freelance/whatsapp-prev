<?php

namespace App\Services\AI;

class AIJsonValidator
{
    public function validate(array $payload): array
    {
        return [
            'intent' => $payload['intent'] ?? 'unclear',
            'confidence' => (float) ($payload['confidence'] ?? 0),
            'needs_human_review' => (bool) ($payload['needs_human_review'] ?? true),
            'summary' => $payload['summary'] ?? null,
            'interpreted_order' => $payload['interpreted_order'] ?? null,
            'questions_or_warnings' => $payload['questions_or_warnings'] ?? [],
        ];
    }
}
