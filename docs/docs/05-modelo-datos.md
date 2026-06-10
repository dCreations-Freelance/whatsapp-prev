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

Clientes recurrentes que reciben mensajes por WhatsApp.

Campos:

- id
- name
- phone
- visit_day
- usual_order
- notes
- consent_status
- is_active
- last_contacted_at
- created_at
- updated_at

## whatsapp_messages

Mensajes enviados y recibidos por WhatsApp.

Campos:

- id
- client_id
- direction
- whatsapp_message_id
- message_type
- template_name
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
- status
- whatsapp_message_id
- scheduled_for
- sent_at
- created_at
- updated_at

Tipos sugeridos:

- first_reminder
- second_reminder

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
