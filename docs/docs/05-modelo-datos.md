# Modelo de datos inicial

## users

Usuarios internos del panel.

Campos:

- id
- name
- email
- password
- role
- is_active
- created_at
- updated_at

## clients

Clientes recurrentes que reciben mensajes por WhatsApp o Telegram.

Campos:

- id
- name
- phone
- provider_chat_id (ID de chat del proveedor, ej. Telegram chat_id; nullable)
- visit_day
- usual_order
- notes
- consent_status
- is_active
- last_contacted_at
- created_at
- updated_at

## messages

Mensajes enviados y recibidos por cualquier proveedor de mensajeria (WhatsApp, Telegram, etc.).

Campos:

- id
- client_id
- provider (`whatsapp`, `telegram`, ...)
- direction (`incoming` / `outgoing`)
- provider_message_id
- message_type (`template`, `text`, ...)
- template_name (solo cuando aplica, ej. WhatsApp)
- body
- status
- error_code
- error_message
- sent_at
- delivered_at
- read_at
- received_at
- created_at
- updated_at

La columna `provider` se indexa para acelerar filtros por proveedor. `provider_message_id` es un identificador unico del mensaje en el proveedor.

## orders

Pedidos generados para revisión humana.

Campos:

- id
- client_id
- status
- source
- original_message
- ai_summary
- interpreted_order
- final_order
- human_notes
- reviewed_by
- reviewed_at
- created_at
- updated_at

Estados sugeridos:

- pending_review
- reviewed
- unclear
- discarded
- cancelled

## ai_interpretations

Resultado bruto y normalizado de la IA.

Campos:

- id
- order_id
- client_id
- input_context
- input_text
- output_json
- intent
- confidence
- needs_human_review
- warnings
- created_at
- updated_at

Intenciones sugeridas:

- confirm_usual_order
- modify_order
- cancel_order
- ask_question
- unclear
- irrelevant

## reminder_logs

Registro de recordatorios enviados.

Campos:

- id
- client_id
- reminder_type
- provider
- status
- provider_message_id
- message_id (FK a `messages.id`, nullable)
- scheduled_for
- sent_at
- responded_at
- created_at
- updated_at

Tipos:

- first_reminder
- second_reminder

Estados del ciclo de vida:

- `pending` — registro creado por el scheduler a la espera del envio.
- `sent` — el proveedor acepto el mensaje y devolvio su ID.
- `failed` — error de envio o falta de `chat_id`; ver `message_id` enlazado para el detalle.
- `cancelled` — bloqueo por falta de consentimiento o cliente inactivo.
- `responded` — el cliente respondio al recordatorio (o a otro mensaje posterior); `responded_at` queda fijado.
- `no_response` — el `first_reminder` no obtuvo respuesta y dio paso a un `second_reminder`.

Proveedores validos en `reminder_logs.provider`: `whatsapp`, `telegram`.

Indices relevantes:

- `(client_id, reminder_type, scheduled_for)` para localizar rapidamente "ya se envio este reminder hoy" e idempotencia.
- `responded_at` para acelerar consultas de "sin respuesta".

## offers

Ofertas definidas manualmente. En el MVP pueden ser opcionales.

Campos:

- id
- title
- description
- starts_at
- ends_at
- is_active
- created_at
- updated_at

## client_offer

Relación opcional entre clientes y ofertas aplicables.

Campos:

- id
- client_id
- offer_id
- created_at
- updated_at

## settings

Configuración básica del sistema.

Campos:

- id
- key
- value
- created_at
- updated_at

## Decisión importante del MVP

El pedido habitual puede empezar como texto libre en `clients.usual_order`.

No se recomienda crear un catálogo complejo de productos en la primera versión salvo que el cliente lo necesite desde el día uno.
