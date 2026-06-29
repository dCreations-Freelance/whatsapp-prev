<?php

namespace App\Services\AI;

use App\Services\AI\Contracts\AiClient;
use App\Services\AI\Prompts\OrderInterpretationPrompt;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAiCompatibleClient implements AiClient
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly OrderInterpretationPrompt $prompt,
    ) {}

    public function name(): string
    {
        return 'openai-compatible';
    }

    public function interpret(AiContext $context): AiResponse
    {
        $apiKey = (string) config('services.ai.api_key', '');

        if ($apiKey === '') {
            return AiResponse::failure('AI_API_KEY no configurada.');
        }

        $baseUrl = rtrim((string) config('services.ai.base_url'), '/');
        $url = $baseUrl.'/chat/completions';
        $model = (string) config('services.ai.model');
        $temperature = (float) config('services.ai.temperature', 0.2);
        $maxTokens = (int) config('services.ai.max_output_tokens', 500);
        $useResponseFormat = (bool) config('services.ai.use_response_format', true);
        $timeout = (int) config('services.ai.timeout', 15);

        $messages = $this->prompt->buildMessages($context);

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ];

        if ($useResponseFormat) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $response = $this->http
                ->withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($timeout)
                ->post($url, $payload)
                ->throw();
        } catch (RequestException $exception) {
            $status = $exception->response?->status();
            $body = $exception->response?->json();

            Log::error('IA: fallo al llamar al proveedor.', [
                'provider' => $this->name(),
                'model' => $model,
                'http_status' => $status,
                'error' => $body['error'] ?? $exception->getMessage(),
            ]);

            return AiResponse::failure('http_error:'.$status, $body !== null ? json_encode($body) : null);
        }

        $rawContent = $response->json('choices.0.message.content');

        if (! is_string($rawContent) || $rawContent === '') {
            return AiResponse::failure('empty_response');
        }

        $usage = $response->json('usage');
        $parsed = $this->parseJsonContent($rawContent);

        return AiResponse::ok($rawContent, $parsed, is_array($usage) ? $usage : null);
    }

    /**
     * Extrae y parsea JSON de una respuesta que puede venir envuelta en ```json ... ```.
     *
     * @return array<string, mixed>|null
     */
    private function parseJsonContent(string $content): ?array
    {
        $trimmed = trim($content);

        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, '```')) {
            $withoutFence = preg_replace('/^```(?:json)?\s*|\s*```\s*$/i', '', $trimmed) ?? $trimmed;
            $trimmed = trim($withoutFence);
        }

        $firstBrace = strpos($trimmed, '{');
        $lastBrace = strrpos($trimmed, '}');

        if ($firstBrace === false || $lastBrace === false || $lastBrace <= $firstBrace) {
            return null;
        }

        $candidate = substr($trimmed, $firstBrace, $lastBrace - $firstBrace + 1);
        $decoded = json_decode($candidate, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Respuesta IA no es JSON valido: '.$candidate);
        }

        return $decoded;
    }
}
