<?php

namespace App\Services\AI;

use App\Models\Client;
use App\Services\AI\Contracts\AiClient;
use Illuminate\Support\Facades\Log;

class AIOrderInterpreterService
{
    public function __construct(
        private readonly AiClient $client,
        private readonly AIJsonValidator $validator,
    ) {}

    /**
     * Interpreta un mensaje entrante de un cliente y devuelve la salida
     * normalizada lista para persistir en AIInterpretation.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{
     *     raw: ?string,
     *     parsed: array<string, mixed>,
     *     warnings: array<int, string>,
     *     error: ?string
     * }
     */
    public function interpret(Client $client, string $message, array $history = []): array
    {
        $context = new AiContext($client, $message, $history);

        try {
            $response = $this->client->interpret($context);
        } catch (\Throwable $exception) {
            Log::error('IA: excepcion al interpretar mensaje.', [
                'client_id' => $client->id,
                'message' => $exception->getMessage(),
            ]);

            return $this->fallback('exception: '.$exception->getMessage());
        }

        if (! $response->isSuccessful()) {
            return $this->fallback($response->error);
        }

        $result = $this->validator->validate($response->parsed);

        $normalized = $result['normalized'];
        $normalized['input_context'] = $context->toArray();
        $normalized['input_text'] = $message;

        return [
            'raw' => $response->rawContent,
            'parsed' => $normalized,
            'warnings' => $result['warnings'],
            'error' => null,
        ];
    }

    /**
     * @return array{
     *     raw: ?string,
     *     parsed: array<string, mixed>,
     *     warnings: array<int, string>,
     *     error: ?string
     * }
     */
    private function fallback(?string $error): array
    {
        $warnings = ['ai_unavailable'];
        if ($error !== null) {
            $warnings[] = $error;
        }

        return [
            'raw' => null,
            'parsed' => [
                'intent' => 'unclear',
                'confidence' => 0.0,
                'needs_human_review' => true,
                'summary' => 'No se ha podido interpretar el mensaje.',
                'interpreted_order' => null,
                'questions_or_warnings' => $warnings,
            ],
            'warnings' => $warnings,
            'error' => $error,
        ];
    }
}
