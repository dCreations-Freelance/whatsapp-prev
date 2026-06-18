# Mensajeria multi-proveedor (WhatsApp + Telegram)

## Objetivo

Integrar multiples proveedores de mensajeria (WhatsApp Business API y Telegram Bot API) bajo una interfaz comun para enviar recordatorios automaticos y recibir respuestas de clientes.

## Arquitectura

La aplicacion expone una interfaz unica `App\Contracts\MessagingService`. Cada proveedor la implementa por separado:

- `App\Services\WhatsApp\WhatsAppService` — Meta Cloud API con plantillas.
- `App\Services\Telegram\TelegramService` — Bot API con mensajes de texto.

El proveedor activo se elige con la variable de entorno `MESSAGING_PROVIDER`:

```env
MESSAGING_PROVIDER=whatsapp
MESSAGING_PROVIDER=telegram
```

El binding en `App\Providers\AppServiceProvider` resuelve la implementacion correcta. Acciones como `SendDailyRemindersAction` dependen de la interfaz y funcionan con cualquier proveedor.

## Mensajes del MVP

Ambos proveedores renderizan el mismo texto para los recordatorios:

### Primer recordatorio

```txt
Hola {{nombre}}, te recordamos tu pedido habitual para hoy:

{{pedido_habitual}}

¿Quieres confirmarlo o hacer algún cambio?
```

### Segundo recordatorio

```txt
Hola {{nombre}}, solo queríamos recordarte el pedido de hoy.
¿Lo mantenemos como de costumbre o necesitas modificar algo?
```

## Estados internos normalizados

Persistidos en `messages.status`:

- `sent` — el proveedor acepto el mensaje y devolvio su ID.
- `delivered` — el proveedor confirmo entrega al destinatario (solo WhatsApp en MVP).
- `read` — el destinatario lo leyo (solo WhatsApp en MVP).
- `received` — mensaje entrante registrado desde el webhook.
- `pending_credentials` — envio simulado por falta de credenciales reales.
- `consent_denied` — bloqueo por falta de consentimiento o cliente inactivo.
- `missing_chat_id` — el cliente no tiene `provider_chat_id` vinculado (Telegram).
- `error` — error de envio, con `error_code` y `error_message` poblados.
- `unknown` — entrada sin mapeo (solo para diagnostico).

## WhatsApp

### Plantillas

Las plantillas deben estar aprobadas en Meta y configuradas en `.env`:

- `WHATSAPP_TEMPLATE_FIRST_REMINDER` — `{{1}}` = nombre del cliente, `{{2}}` = pedido habitual.
- `WHATSAPP_TEMPLATE_SECOND_REMINDER` — `{{1}}` = nombre del cliente.
- `WHATSAPP_TEMPLATE_LANGUAGE` — codigo BCP-47 (por defecto `es_ES`).

### Webhook

- `GET /webhooks/whatsapp` — verificacion de Meta.
- `POST /webhooks/whatsapp` — eventos. Valida firma HMAC-SHA256 cuando se configura `WHATSAPP_APP_SECRET`.

## Telegram

### Requisitos

- Crear el bot con `@BotFather` en Telegram.
- Obtener el token (`TELEGRAM_BOT_TOKEN`).
- Anotar el `chat_id` de cada cliente y cargarlo en `clients.provider_chat_id`.

### Vinculacion del chat_id

El bot debe recibir al menos un mensaje del cliente para que Telegram le asigne un `chat_id`. La vinculacion es manual desde el panel: el operador abre el detalle del cliente y pega el ID numerico.

### Registro del webhook

Una vez desplegado el backend, se registra la URL del webhook en Telegram:

```bash
php artisan messaging:register-webhook --provider=telegram
```

El comando genera un `secret_token` aleatorio, llama a `setWebhook` con `allowed_updates: ['message']` y muestra el valor a guardar en `TELEGRAM_WEBHOOK_SECRET`. El webhook publico debe ser HTTPS.

Para eliminarlo:

```bash
php artisan messaging:register-webhook --provider=telegram --remove
```

### Webhook

- `POST /webhooks/telegram` — recibe updates de Telegram. Valida `X-Telegram-Bot-Api-Secret-Token` cuando se configura `TELEGRAM_WEBHOOK_SECRET`.

### Limitaciones

- Telegram no entrega callbacks de delivered/read, asi que esas columnas quedan en `null` para mensajes de este proveedor.

## Variables de entorno

```env
# Proveedor activo
MESSAGING_PROVIDER=whatsapp

# WhatsApp
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_BUSINESS_ACCOUNT_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_APP_SECRET=
WHATSAPP_API_VERSION=v20.0
WHATSAPP_TEMPLATE_FIRST_REMINDER=first_reminder
WHATSAPP_TEMPLATE_SECOND_REMINDER=second_reminder
WHATSAPP_TEMPLATE_LANGUAGE=es_ES

# Telegram
TELEGRAM_BOT_TOKEN=
TELEGRAM_WEBHOOK_SECRET=
TELEGRAM_PARSE_MODE=
```

## Webhook en local

Exponer el endpoint con HTTPS publico durante el desarrollo (ngrok, cloudflared, devtunnel, etc.) y configurarlo en el proveedor correspondiente:

```txt
# Meta WhatsApp
URL: https://<tunel>.ngrok-free.app/webhooks/whatsapp
Token: valor de WHATSAPP_VERIFY_TOKEN

# Telegram (via artisan)
TELEGRAM_BOT_TOKEN=<token>
php artisan messaging:register-webhook --provider=telegram --url=https://<tunel>.ngrok-free.app/webhooks/telegram
```

## Restricciones

- No enviar mensajes a clientes sin consentimiento aprobado.
- No enviar ofertas no definidas.
- No confirmar pedidos automaticamente.
- No crear un chatbot libre.
- No usar la IA para inventar productos, precios ni promociones.
- No hardcodear tokens ni el webhook secret.
- Validar siempre la firma o el secret del webhook cuando sea posible.
