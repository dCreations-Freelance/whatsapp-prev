<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ProcessIncomingTelegramMessageAction;
use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramWebhookParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private readonly TelegramWebhookParser $parser,
        private readonly ProcessIncomingTelegramMessageAction $processIncoming,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        if (! $this->isSecretValid($request)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = $this->decodePayload($request);

        try {
            $parsed = $this->parser->parse($payload);
        } catch (\Throwable $exception) {
            Log::error('Telegram: error al parsear payload del webhook.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['ok' => true]);
        }

        foreach ($parsed['incoming_messages'] as $message) {
            try {
                $this->processIncoming->execute($message);
            } catch (\Throwable $exception) {
                Log::error('Telegram: error al procesar mensaje entrante.', [
                    'message' => $exception->getMessage(),
                    'message_id' => $message['id'] ?? null,
                ]);
            }
        }

        return response()->json(['ok' => true]);
    }

    private function isSecretValid(Request $request): bool
    {
        $expected = (string) config('services.telegram.webhook_secret');

        if ($expected === '') {
            return true;
        }

        $provided = $request->header('X-Telegram-Bot-Api-Secret-Token');

        if (! is_string($provided) || $provided === '') {
            return false;
        }

        return hash_equals($expected, $provided);
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(Request $request): array
    {
        $decoded = json_decode($request->getContent(), true);

        if (! is_array($decoded)) {
            return [];
        }

        return $decoded;
    }
}
