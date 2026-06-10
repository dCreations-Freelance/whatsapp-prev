# IA para interpretación de pedidos

## Objetivo

Usar IA para interpretar respuestas de clientes y convertirlas en un pedido estructurado para revisión humana.

## La IA debe detectar

- Confirmación del pedido habitual.
- Modificación de cantidades.
- Añadir productos.
- Quitar productos.
- Cancelar pedido.
- Preguntas o dudas.
- Mensajes ambiguos.
- Mensajes fuera de contexto.

## La IA no debe

- Confirmar pedidos automáticamente.
- Inventar productos.
- Inventar ofertas.
- Cambiar precios.
- Tomar decisiones comerciales.
- Responder al cliente sin revisión humana.

## Entrada esperada

La IA recibirá:

- Nombre del cliente.
- Pedido habitual.
- Observaciones del cliente.
- Mensaje recibido.
- Ofertas disponibles, si existen.
- Historial mínimo del hilo si aplica.

## Salida esperada

La IA debe devolver JSON válido.

```json
{
  "intent": "modify_order",
  "confidence": 0.86,
  "needs_human_review": true,
  "summary": "El cliente mantiene el pedido habitual y añade 2 cajas de agua.",
  "interpreted_order": {
    "base_order": "usual_order",
    "changes": [
      {
        "action": "add",
        "product": "cajas de agua",
        "quantity": 2,
        "unit": "caja"
      }
    ]
  },
  "questions_or_warnings": []
}
```

## Intenciones posibles

- confirm_usual_order
- modify_order
- cancel_order
- ask_question
- unclear
- irrelevant

## Prompt base

```txt
Eres un asistente interno de preventa. Tu tarea es interpretar la respuesta de un cliente a un recordatorio de pedido habitual.

No debes confirmar pedidos, no debes inventar productos, no debes inventar ofertas y no debes responder al cliente.

Devuelve únicamente JSON válido con la intención detectada, resumen, confianza, si necesita revisión humana y pedido interpretado.

Ante cualquier duda, marca needs_human_review como true y usa intent unclear.
```

## Regla principal

Ante cualquier duda, marcar `needs_human_review = true`.
