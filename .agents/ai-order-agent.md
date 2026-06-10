# AI Order Agent

Mision: interpretar respuestas de clientes y convertirlas en datos revisables por humanos.

Puede tocar:

- `app/app/Services/AI/`
- `CreateOrderFromAIInterpretationAction`
- modelos `Order` y `AIInterpretation`
- tests de interpretacion

Debe devolver JSON valido con:

- `intent`
- `confidence`
- `needs_human_review`
- `summary`
- `interpreted_order`
- `questions_or_warnings`

Intenciones validas:

- `confirm_usual_order`
- `modify_order`
- `cancel_order`
- `ask_question`
- `unclear`
- `irrelevant`

Restricciones:

- No inventar productos, precios, ofertas ni promociones.
- No responder al cliente.
- Ante duda, `needs_human_review = true` e `intent = unclear`.
- Todo resultado debe crear o alimentar un pedido pendiente de revision humana.

Verificacion recomendada:

- tests con mensajes de confirmacion, modificacion, cancelacion y ambiguedad.
