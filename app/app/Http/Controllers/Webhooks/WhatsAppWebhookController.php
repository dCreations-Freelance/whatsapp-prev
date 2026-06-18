<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\ProcessIncomingWhatsAppMessageAction;
use App\Actions\ProcessWhatsAppStatusUpdateAction;
use App\Http\Controllers\Controller;
use App\Services\WhatsApp\WhatsAppWebhookParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class WhatsAppWebhookController extends Controller
{
    public function __construct(
        private readonly WhatsAppWebhookParser $parser,
        private readonly ProcessIncomingWhatsAppMessageAction $processIncoming,
        private readonly ProcessWhatsAppStatusUpdateAction $processStatus,
    ) {}

    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode !== 'subscribe' || ! is_string($token) || $token === '') {
            abort(403, 'Modo de verificacion no soportado.');
        }

        $expected = (string) config('services.whatsapp.verify_token');

        if ($expected === '' || ! hash_equals($expected, $token)) {
            abort(403, 'Token de verificacion invalido.');
        }

        if (! is_string($challenge) || $challenge === '') {
            abort(403, 'Challenge ausente.');
        }

        return response($challenge, 200, ['Content-Type' => 'text/plain']);
    }

    public function handle(Request $request): JsonResponse
    {
        if (! $this->isSignatureValid($request)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $payload = $this->decodePayload($request);

        try {
            $parsed = $this->parser->parse($payload);
        } catch (\Throwable $exception) {
            Log::error('WhatsApp: error al parsear payload del webhook.', [
                'message' => $exception->getMessage(),
            ]);

            return response()->json(['status' => 'ok']);
        }

        foreach ($parsed['incoming_messages'] as $message) {
            try {
                $this->processIncoming->execute($message);
            } catch (\Throwable $exception) {
                Log::error('WhatsApp: error al procesar mensaje entrante.', [
                    'message' => $exception->getMessage(),
                    'whatsapp_message_id' => $message['id'] ?? null,
                ]);
            }
        }

        foreach ($parsed['status_updates'] as $update) {
            try {
                $this->processStatus->execute($update);
            } catch (\Throwable $exception) {
                Log::error('WhatsApp: error al procesar status update.', [
                    'message' => $exception->getMessage(),
                    'whatsapp_message_id' => $update['message_id'] ?? null,
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    private function isSignatureValid(Request $request): bool
    {
        $appSecret = (string) config('services.whatsapp.app_secret');

        if ($appSecret === '') {
            return true;
        }

        $signature = $request->header('X-Hub-Signature-256');

        if (! is_string($signature) || $signature === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);

        return hash_equals($expected, $signature);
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
