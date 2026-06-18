# WhatsApp Business API

## Objetivo

Integrar WhatsApp Business API oficial para enviar recordatorios automáticos y recibir respuestas de clientes.

## Requisitos previos

- Cuenta de Meta Business.
- WhatsApp Business API oficial.
- Número configurado.
- Plantillas aprobadas.
- Webhook público con HTTPS.
- Token de acceso seguro.
- Consentimiento de clientes gestionado por la empresa.

## Mensajes del MVP

### Primer recordatorio

Mensaje enviado el día fijo de visita/pedido.

Ejemplo:

```txt
Hola {{nombre}}, te recordamos tu pedido habitual para hoy:

{{pedido_habitual}}

¿Quieres confirmarlo o hacer algún cambio?
```

### Segundo recordatorio

Mensaje enviado si no hay respuesta.

Ejemplo:

```txt
Hola {{nombre}}, solo queríamos recordarte el pedido de hoy.
¿Lo mantenemos como de costumbre o necesitas modificar algo?
```

## Eventos a gestionar

- Verificación del webhook.
- Mensaje enviado.
- Mensaje entregado.
- Mensaje leído.
- Mensaje recibido.
- Error de envío.

## Restricciones

- No enviar mensajes a clientes sin consentimiento.
- No enviar ofertas no definidas.
- No confirmar pedidos automáticamente.
- No crear un chatbot libre.
- No usar la IA para inventar productos, precios ni promociones.

## Servicio propuesto

Clase: `App\Services\WhatsApp\WhatsAppService`

Responsabilidades:

- Enviar plantilla de primer recordatorio.
- Enviar plantilla de segundo recordatorio.
- Registrar el `whatsapp_message_id` devuelto por Meta.
- Registrar errores normalizados (`status=error`, `error_code`, `error_message`).
- Bloquear envíos a clientes sin consentimiento aprobado o inactivos.
- Operar en modo "fake" cuando no hay credenciales reales, registrando el mensaje con `status=pending_credentials` para que la UI y los tests puedan seguir trabajando.

Apoya la integración:

- `App\Services\WhatsApp\WhatsAppStatusNormalizer`: catálogo único de estados permitidos y mensajes de error por código.
- `App\Services\WhatsApp\WhatsAppWebhookParser`: convierte un payload de la Cloud API en `incoming_messages` y `status_updates`.
- `App\Actions\ProcessIncomingWhatsAppMessageAction`: persiste mensajes entrantes, identifica el cliente por teléfono y actualiza `last_contacted_at`.
- `App\Actions\ProcessWhatsAppStatusUpdateAction`: actualiza `delivered_at`, `read_at`, `sent_at` y los campos de error.
- `App\Http\Controllers\Webhooks\WhatsAppWebhookController`: expone `GET /webhooks/whatsapp` (verificación) y `POST /webhooks/whatsapp` (eventos). Valida la firma HMAC-SHA256 cuando se configura `WHATSAPP_APP_SECRET` y responde `200` aunque algo falle, para evitar reintentos de Meta.

## Estados internos normalizados

Persistidos en `whatsapp_messages.status`:

- `pending_credentials` — envío simulado por falta de credenciales.
- `consent_denied` — bloqueo por falta de consentimiento o cliente inactivo.
- `sent` — Meta aceptó el mensaje y devolvió `messages[0].id`.
- `delivered` — Meta confirmó entrega.
- `read` — Meta confirmó lectura.
- `received` — mensaje entrante registrado.
- `error` — error de envío o rechazo de la API, con `error_code` y `error_message` poblados.
- `unknown` — entrada sin mapeo (solo para diagnóstico).

## Plantillas esperadas

Las plantillas deben estar aprobadas en Meta y configuradas en `.env`:

- `WHATSAPP_TEMPLATE_FIRST_REMINDER` — `{{1}}` = nombre del cliente, `{{2}}` = pedido habitual.
- `WHATSAPP_TEMPLATE_SECOND_REMINDER` — `{{1}}` = nombre del cliente.
- `WHATSAPP_TEMPLATE_LANGUAGE` — código BCP-47 (por defecto `es_ES`).

## Variables de entorno

```env
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_BUSINESS_ACCOUNT_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_APP_SECRET=
WHATSAPP_API_VERSION=v20.0
WHATSAPP_TEMPLATE_FIRST_REMINDER=first_reminder
WHATSAPP_TEMPLATE_SECOND_REMINDER=second_reminder
WHATSAPP_TEMPLATE_LANGUAGE=es_ES
```

## Webhook en local

Exponer el endpoint con HTTPS público durante el desarrollo (ngrok, cloudflared, devtunnel, etc.) y configurarlo en Meta:

```txt
URL: https://<tunel>.ngrok-free.app/webhooks/whatsapp
Token: valor de WHATSAPP_VERIFY_TOKEN
Campos suscritos: messages
```
