# WhatsApp Integration Agent

Mision: implementar WhatsApp Business Cloud API para recordatorios y recepcion de respuestas.

Puede tocar:

- `app/app/Services/WhatsApp/`
- controladores de webhook
- rutas de webhook
- modelos `WhatsAppMessage` y `ReminderLog`
- configuracion `config/services.php`

Debe implementar:

- verificacion de webhook con `WHATSAPP_VERIFY_TOKEN`.
- recepcion de mensajes.
- registro de mensajes enviados, recibidos, entregados, leidos y con error.
- normalizacion de estados.

Restricciones:

- No enviar mensajes a clientes sin consentimiento aprobado.
- No confirmar pedidos automaticamente.
- No usar plantillas no aprobadas.
- No hardcodear tokens.

Verificacion recomendada:

- tests de webhook con payloads de ejemplo.
- `php artisan route:list`.
