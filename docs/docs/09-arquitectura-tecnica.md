# Arquitectura técnica

## Stack propuesto

- Laravel
- PHP 8.3+
- MySQL o MariaDB
- Laravel Scheduler
- Laravel Queues
- Redis opcional
- Blade o Livewire para panel interno
- WhatsApp Business Cloud API
- OpenAI API o Gemini API para interpretación
- Docker para entorno local

## Componentes

### Backend Laravel

Responsable de:

- autenticación;
- clientes;
- pedidos;
- mensajes;
- webhooks;
- integración IA;
- integración WhatsApp;
- scheduler.

### WhatsAppService

Servicio encargado de:

- enviar plantillas;
- enviar mensajes permitidos;
- procesar estados;
- registrar errores.

Pieza: `App\Services\WhatsApp\WhatsAppService`.

Apoyado por:

- `App\Services\WhatsApp\WhatsAppStatusNormalizer` — catálogo único de estados y mensajes de error.
- `App\Actions\ProcessWhatsAppStatusUpdateAction` — aplica los updates a `whatsapp_messages`.
- `App\Actions\ProcessIncomingWhatsAppMessageAction` — identifica al cliente por teléfono y guarda el mensaje.
- `App\Http\Controllers\Webhooks\WhatsAppWebhookController` — endpoints `GET/POST /webhooks/whatsapp` con verificación por `WHATSAPP_VERIFY_TOKEN` y validación de firma HMAC-SHA256 con `WHATSAPP_APP_SECRET`.

### AIOrderInterpreterService

Servicio encargado de:

- construir el prompt;
- enviar mensaje a IA;
- validar JSON;
- devolver interpretación estructurada.

### ReminderScheduler

Proceso programado encargado de:

- buscar clientes con pedido ese día;
- enviar primer recordatorio;
- detectar no respuestas;
- enviar segundo recordatorio.

### WebhookController

Controlador encargado de:

- recibir eventos de WhatsApp;
- validar webhook (token + firma HMAC-SHA256);
- guardar mensajes;
- lanzar interpretación IA;
- crear pedido pendiente.

Implementado en `App\Http\Controllers\Webhooks\WhatsAppWebhookController`. Rutas registradas en `routes/webhooks.php` y excluidas de CSRF en `bootstrap/app.php`.

## Principios técnicos

- Lógica de negocio fuera de controladores.
- Servicios separados para WhatsApp e IA.
- Guardar logs de todo lo importante.
- No borrar mensajes.
- No confirmar automáticamente.
- Todo pedido generado por IA debe pasar por revisión humana.

## Estructura sugerida

```txt
app/
  Actions/
    SendDailyRemindersAction.php
    ProcessIncomingWhatsAppMessageAction.php
    ProcessWhatsAppStatusUpdateAction.php
    CreateOrderFromAIInterpretationAction.php
    ReviewOrderAction.php
  Services/
    WhatsApp/
      WhatsAppService.php
      WhatsAppWebhookParser.php
      WhatsAppStatusNormalizer.php
    AI/
      AIOrderInterpreterService.php
      AIJsonValidator.php
  Support/
    PhoneNumber.php
  Models/
    Client.php
    Order.php
    WhatsAppMessage.php
    AIInterpretation.php
    ReminderLog.php
    Offer.php
  Http/
    Controllers/
      Admin/
      Webhooks/
        WhatsAppWebhookController.php
  routes/
    webhooks.php
```
