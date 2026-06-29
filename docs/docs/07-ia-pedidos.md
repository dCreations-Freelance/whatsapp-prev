# IA para interpretacion de pedidos

## Objetivo

Usar IA para interpretar respuestas de clientes y convertirlas en un pedido estructurado para revision humana.

## Proveedor por defecto: OpenCode Go

El sistema se integra con [OpenCode Go](https://opencode.ai/docs/es/go/) a traves de su endpoint OpenAI-compatible.

- URL: `https://opencode.ai/zen/go/v1/chat/completions`
- Modelo por defecto: `deepseek-v4-flash` (el mas economico, 31.650 req / 5h).
- Auth: `Authorization: Bearer <AI_API_KEY>`.

Como el endpoint es OpenAI-compatible, se puede cambiar a cualquier otro proveedor (Together, Groq, OpenRouter, etc.) sin tocar codigo: solo hay que ajustar `AI_BASE_URL` y `AI_MODEL` en `.env`.

## Arquitectura

```
Message entrante (webhook WhatsApp/Telegram)
        |
        v
ProcessIncoming*MessageAction
        |
        v
InterpretIncomingMessageAction
        |
        v
AIOrderInterpreterService
        |--> AiClient (OpenAiCompatibleClient)
        |       |--> OrderInterpretationPrompt
        |       |--> HTTP POST a AI_BASE_URL/chat/completions
        |       v
        |    AiResponse (raw + parsed)
        |
        |--> AIJsonValidator (normaliza y valida)
        |
        v
AIInterpretation persistida
        |
        v
Si intent ∈ {confirm_usual_order, modify_order, cancel_order}:
        CreateOrderFromAIInterpretationAction -> Order (pending_review)
Si intent ∈ {ask_question, irrelevant, unclear}:
        Solo AIInterpretation (queda en bandeja para revision humana)
```

## La IA debe detectar

- Confirmacion del pedido habitual.
- Modificacion de cantidades.
- Anadir productos.
- Quitar productos.
- Cancelar pedido.
- Preguntas o dudas.
- Mensajes ambiguos.
- Mensajes fuera de contexto.

## La IA no debe

- Confirmar pedidos automaticamente.
- Inventar productos.
- Inventar ofertas.
- Cambiar precios.
- Tomar decisiones comerciales.
- Responder al cliente sin revision humana.

## Entrada

El sistema envia al modelo:

- Nombre del cliente.
- Dia de visita.
- Pedido habitual.
- Notas del cliente.
- Ultimos `AI_HISTORY_SIZE` mensajes (5 por defecto) del cliente como contexto.
- Mensaje entrante.

## Salida esperada (JSON)

El modelo debe devolver un JSON con este esquema:

```json
{
  "intent": "modify_order",
  "confidence": 0.86,
  "needs_human_review": true,
  "summary": "El cliente mantiene el pedido habitual y anade 2 cajas de agua.",
  "interpreted_order": {
    "base_order": "usual_order",
    "changes": [
      {
        "action": "add",
        "product": "cajas de agua",
        "quantity": 2,
        "unit": "caja"
      }
    ],
    "free_text": null
  },
  "questions_or_warnings": []
}
```

### Intenciones validas

- `confirm_usual_order`
- `modify_order`
- `cancel_order`
- `ask_question`
- `unclear`
- `irrelevant`

### Acciones de cambio validas

- `add` - anadir un producto.
- `remove` - quitar un producto.
- `replace` - sustituir un producto por otro.
- `keep` - mantener sin cambios.

## Prompt base

El prompt completo esta en `app/Services/AI/Prompts/OrderInterpretationPrompt.php`. El `system` resume:

```txt
Eres un asistente interno de preventa. Tu unica tarea es interpretar la respuesta
de un cliente a un recordatorio de pedido y devolverla como JSON valido.

Reglas estrictas:
- No confirmas pedidos. Solo describes lo que el cliente ha dicho.
- No inventas productos, precios, ofertas ni cantidades.
- Ante cualquier duda, marca "needs_human_review" como true y "intent" como "unclear".
- No respondes al cliente. Tu salida es exclusivamente JSON.
```

## Manejo de errores

- Si la API falla (HTTP no 2xx), se registra un log de error, la interpretacion queda como `unclear` con `needs_human_review=true` y un warning describiendo el error HTTP. **El webhook sigue respondiendo 200**.
- Si la respuesta no es JSON valido o viene envuelta en ```json ... ```, el cliente intenta extraer el primer bloque `{...}` y validarlo. Si falla, fallback a `unclear` con warning.
- Si `AI_API_KEY` esta vacia, el sistema marca todo como `unclear` con `needs_human_review=true` y un warning de "AI_API_KEY no configurada".

## Persistencia

Cada interpretacion se guarda en `ai_interpretations`:

- `order_id` (nullable) - si la intencion es relevante, se enlaza al `Order` creado.
- `client_id` - cliente interpretado.
- `input_context` - contexto enviado (cliente, pedido habitual, historial).
- `input_text` - mensaje entrante literal.
- `output_json` - respuesta normalizada lista para revision.
- `raw_response` - respuesta cruda del proveedor (para auditoria).
- `intent` - una de las 6 intenciones validas.
- `confidence` - 0 a 1.
- `needs_human_review` - bool.
- `warnings` - lista de strings con problemas detectados.

## Variables de entorno

```env
AI_PROVIDER=opencode-go
AI_BASE_URL=https://opencode.ai/zen/go/v1
AI_MODEL=deepseek-v4-flash
AI_API_KEY=
AI_CONFIDENCE_THRESHOLD=0.75
AI_TIMEOUT=15
AI_TEMPERATURE=0.2
AI_MAX_OUTPUT_TOKENS=500
AI_HISTORY_SIZE=5
AI_USE_RESPONSE_FORMAT=true
```

## Ejemplo curl

```bash
curl -X POST "$AI_BASE_URL/chat/completions" \
  -H "Authorization: Bearer $AI_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "deepseek-v4-flash",
    "messages": [
      {"role": "system", "content": "..."},
      {"role": "user", "content": "..."}
    ],
    "temperature": 0.2,
    "max_tokens": 500,
    "response_format": {"type": "json_object"}
  }'
```

## Regla principal

Ante cualquier duda, marcar `needs_human_review = true`.
