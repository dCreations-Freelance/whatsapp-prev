<?php

namespace App\Actions;

use App\Models\AIInterpretation;
use App\Models\Client;
use App\Models\Message;
use App\Models\Order;
use App\Services\AI\AIOrderInterpreterService;
use Illuminate\Support\Facades\Log;

class InterpretIncomingMessageAction
{
    private const RELEVANT_INTENTS = [
        'confirm_usual_order',
        'modify_order',
        'cancel_order',
    ];

    public function __construct(
        private readonly AIOrderInterpreterService $interpreter,
        private readonly CreateOrderFromAIInterpretationAction $createOrder,
    ) {}

    public function execute(Client $client, Message $incoming): ?Order
    {
        $historySize = (int) config('services.ai.history_size', 5);
        $history = $this->loadHistory($client, $incoming, $historySize);

        $messageBody = (string) ($incoming->body ?? '');

        $result = $this->interpreter->interpret($client, $messageBody, $history);

        $parsed = $result['parsed'];
        $parsed['raw_response'] = $result['raw'] !== null
            ? ['raw_content' => $result['raw']]
            : null;

        if (in_array($parsed['intent'], self::RELEVANT_INTENTS, true)) {
            $order = $this->createOrder->execute($client, $messageBody, $parsed);

            $this->logInterpretation($client, $incoming, $parsed, $result['warnings'], $order->id);

            return $order;
        }

        $this->persistInterpretation($client, $messageBody, $parsed, $result['warnings']);

        $this->logInterpretation($client, $incoming, $parsed, $result['warnings'], null);

        return null;
    }

    /**
     * @param  array<int, string>  $warnings
     */
    private function persistInterpretation(
        Client $client,
        string $messageBody,
        array $parsed,
        array $warnings,
    ): AIInterpretation {
        return AIInterpretation::create([
            'order_id' => null,
            'client_id' => $client->id,
            'input_context' => $parsed['input_context'] ?? null,
            'input_text' => $messageBody,
            'output_json' => $parsed,
            'raw_response' => $parsed['raw_response'] ?? null,
            'intent' => $parsed['intent'],
            'confidence' => $parsed['confidence'],
            'needs_human_review' => $parsed['needs_human_review'],
            'warnings' => $warnings,
        ]);
    }

    /**
     * @param  array<string, mixed>  $parsed
     * @param  array<int, string>  $warnings
     */
    private function logInterpretation(
        Client $client,
        Message $incoming,
        array $parsed,
        array $warnings,
        ?int $orderId,
    ): void {
        Log::info('IA: interpretacion registrada.', [
            'client_id' => $client->id,
            'message_id' => $incoming->id,
            'ai_interpretation_id' => AIInterpretation::query()
                ->where('client_id', $client->id)
                ->where('input_text', $incoming->body)
                ->latest('id')
                ->value('id'),
            'intent' => $parsed['intent'],
            'confidence' => $parsed['confidence'],
            'needs_human_review' => $parsed['needs_human_review'],
            'warnings' => $warnings,
            'order_id' => $orderId,
        ]);
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    private function loadHistory(Client $client, Message $incoming, int $size): array
    {
        if ($size <= 0) {
            return [];
        }

        $previous = Message::query()
            ->where('client_id', $client->id)
            ->where('id', '!=', $incoming->id)
            ->orderByDesc('received_at')
            ->limit($size)
            ->get(['direction', 'body', 'received_at']);

        $entries = [];
        foreach ($previous->reverse() as $message) {
            $role = $message->direction === 'incoming' ? 'user' : 'assistant';
            $content = (string) ($message->body ?? '');
            if ($content === '') {
                continue;
            }
            $entries[] = ['role' => $role, 'content' => $content];
        }

        return $entries;
    }
}
