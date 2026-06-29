<?php

namespace App\Services\AI\Prompts;

use App\Services\AI\AiContext;

class OrderInterpretationPrompt
{
    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function buildMessages(AiContext $context): array
    {
        return [
            ['role' => 'system', 'content' => $this->systemPrompt()],
            ['role' => 'user', 'content' => $this->userPrompt($context)],
        ];
    }

    private function systemPrompt(): string
    {
        return <<<'TEXT'
Eres un asistente interno de preventa. Tu unica tarea es interpretar la respuesta de un cliente a un recordatorio de pedido y devolverla como JSON valido.

Reglas estrictas:
- No confirmas pedidos. Solo describes lo que el cliente ha dicho.
- No inventas productos, precios, ofertas ni cantidades.
- Ante cualquier duda, marca "needs_human_review" como true y "intent" como "unclear".
- No respondes al cliente. Tu salida es exclusivamente JSON.
- Si el mensaje es una conversacion ajena al pedido, marca intent = "irrelevant".
- Si el cliente hace una pregunta sin confirmar, modificar ni cancelar, marca intent = "ask_question".
- "confidence" es un numero entre 0 y 1 que refleja tu seguridad.

Intenciones validas (campo "intent"):
- "confirm_usual_order"
- "modify_order"
- "cancel_order"
- "ask_question"
- "unclear"
- "irrelevant"

Esquema JSON obligatorio:
{
  "intent": "...",
  "confidence": 0.0,
  "needs_human_review": true,
  "summary": "...",
  "interpreted_order": {
    "base_order": "usual_order" | "empty" | "free_text",
    "changes": [
      {"action": "add" | "remove" | "replace" | "keep", "product": "...", "quantity": 0, "unit": "..."}
    ],
    "free_text": null
  },
  "questions_or_warnings": ["..."]
}

Si no hay cambios, "changes" es un array vacio. Si el pedido no se interpreta, "interpreted_order" puede ser null.
TEXT;
    }

    private function userPrompt(AiContext $context): string
    {
        $client = $context->client;
        $historyText = $this->formatHistory($context->history);

        return sprintf(
            "Cliente: %s\nDia de visita: %s\nPedido habitual: %s\nNotas: %s\n\nHistorial reciente:\n%s\n\nMensaje entrante:\n%s",
            $client->name,
            $client->visit_day ?? '-',
            $client->usual_order ?? '(sin pedido habitual registrado)',
            $client->notes ?? '(sin notas)',
            $historyText !== '' ? $historyText : '(sin historial)',
            $context->incomingMessage,
        );
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    private function formatHistory(array $history): string
    {
        if ($history === []) {
            return '';
        }

        $lines = [];
        foreach ($history as $entry) {
            $role = $entry['role'] ?? 'user';
            $content = $entry['content'] ?? '';
            $lines[] = "- [{$role}] {$content}";
        }

        return implode("\n", $lines);
    }
}
