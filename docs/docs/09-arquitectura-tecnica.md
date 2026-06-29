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
- Telegram Bot API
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
- integración Telegram;
- scheduler.

### MessagingService (interfaz)

Interfaz comun para todos los proveedores de mensajeria (`App\Contracts\MessagingService`). Expone `name()`, `hasRealCredentials()`, `defaultChatId(Client)`, `sendMessage(Client, text)`, `sendFirstReminder(Client)` y `sendSecondReminder(Client)`. El proveedor activo se elige en runtime con `MESSAGING_PROVIDER`; el binding esta en `AppServiceProvider`.

Implementaciones:

- `App\Services\WhatsApp\WhatsAppService` — usa plantillas y firma HMAC.
- `App\Services\Telegram\TelegramService` — usa `sendMessage` y valida `X-Telegram-Bot-Api-Secret-Token`.

### WhatsAppService

Pieza: `App\Services\WhatsApp\WhatsAppService`.

Apoyado por:

- `App\Services\WhatsApp\WhatsAppStatusNormalizer` — catálogo de estados y mensajes de error Meta.
- `App\Actions\ProcessWhatsAppStatusUpdateAction` — aplica delivered/read/failed a `messages` filtrando por `provider='whatsapp'`.
- `App\Actions\ProcessIncomingWhatsAppMessageAction` — identifica al cliente por teléfono y guarda el mensaje como `provider='whatsapp'`.
- `App\Http\Controllers\Webhooks\WhatsAppWebhookController` — endpoints `GET/POST /webhooks/whatsapp` con verificación por `WHATSAPP_VERIFY_TOKEN` y validación de firma HMAC-SHA256 con `WHATSAPP_APP_SECRET`.

### TelegramService

Pieza: `App\Services\Telegram\TelegramService`.

Apoyado por:

- `App\Services\Telegram\TelegramStatusNormalizer` — catálogo de errores HTTP-style de la Bot API.
- `App\Actions\ProcessIncomingTelegramMessageAction` — identifica al cliente por `provider_chat_id` y guarda el mensaje como `provider='telegram'`.
- `App\Http\Controllers\Webhooks\TelegramWebhookController` — `POST /webhooks/telegram` con validación de `X-Telegram-Bot-Api-Secret-Token`.
- `App\Console\Commands\MessagingRegisterWebhookCommand` — `php artisan messaging:register-webhook --provider=telegram` para registrar el webhook via `setWebhook`.

### AIOrderInterpreterService

Servicio encargado de:

- construir el prompt;
- enviar mensaje a IA;
- validar JSON;
- devolver interpretación estructurada.

Implementado por:

- `App\Services\AI\Contracts\AiClient` — contrato agnóstico del proveedor.
- `App\Services\AI\OpenAiCompatibleClient` — implementación por defecto que habla contra cualquier endpoint `/v1/chat/completions` (OpenCode Go por defecto, compatible con OpenAI/Together/Groq/OpenRouter).
- `App\Services\AI\Prompts\OrderInterpretationPrompt` — genera `system` + `user` con el contexto del cliente.
- `App\Services\AI\AIJsonValidator` — valida y normaliza el JSON de salida (enum de intents, tipos, confianza 0-1, estructura de `interpreted_order`).
- `App\Services\AI\AIOrderInterpreterService` — orquesta cliente + prompt + validador, con fallback a `unclear` + `needs_human_review=true` ante cualquier error.
- `App\Services\AI\AiContext` y `App\Services\AI\AiResponse` — DTOs inmutables.
- `App\Actions\InterpretIncomingMessageAction` — carga historial, llama al intérprete, persiste `AIInterpretation` y crea `Order` si la intención es relevante.
- `App\Actions\ProcessIncomingWhatsAppMessageAction` y `App\Actions\ProcessIncomingTelegramMessageAction` — invocan la acción anterior dentro de try/catch tras guardar el `Message`.
- `App\Providers\AppServiceProvider` — bindea `AiClient` a `OpenAiCompatibleClient`.

Proveedor por defecto: OpenCode Go (`AI_BASE_URL=https://opencode.ai/zen/go/v1`, `AI_MODEL=deepseek-v4-flash`). Se puede cambiar solo tocando `.env`.

### ReminderScheduler

Proceso programado encargado de:

- buscar clientes con pedido ese día;
- enviar primer recordatorio;
- detectar no respuestas;
- enviar segundo recordatorio;
- marcar como `no_response` los recordatorios sin respuesta.

Implementado por:

- `App\Actions\ProcessRemindersAction` — orquesta las dos etapas (`first` y `second`) sobre `MessagingService`. Persiste cada envio en `reminder_logs` y devuelve un `ProcessRemindersResult` con contadores.
- `App\Actions\MarkReminderResponsesAction` — marca como `responded` los `ReminderLog` pendientes o enviados del cliente cuando llega un mensaje entrante.
- `App\Observers\MessageObserver` — al guardar un `Message` con `direction=incoming`, dispara `MarkReminderResponsesAction` con el `received_at`.
- `App\Console\Commands\SendRemindersCommand` — expone `php artisan preventa:reminders [--day=] [--stage=first|second] [--dry-run] [--force]`.
- `routes/console.php` — registra dos tareas `Schedule::command('preventa:reminders --stage=...')` con `dailyAt`, `withoutOverlapping(30)` y zona horaria `APP_TIMEZONE`.
- `docker-compose.yml` — servicio `preventa_scheduler` que ejecuta `php artisan schedule:work` en bucle.

### WebhookController

Controlador encargado de:

- recibir eventos de WhatsApp o Telegram;
- validar webhook (verify_token + firma HMAC-SHA256 para WhatsApp; `X-Telegram-Bot-Api-Secret-Token` para Telegram);
- guardar mensajes;
- lanzar interpretación IA;
- crear pedido pendiente.

Implementado en `App\Http\Controllers\Webhooks\WhatsAppWebhookController` y `App\Http\Controllers\Webhooks\TelegramWebhookController`. Rutas registradas en `routes/webhooks.php` y excluidas de CSRF en `bootstrap/app.php` (exclusion generica `webhooks/*`).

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
  Contracts/
    MessagingService.php
  Actions/
    ProcessRemindersAction.php
    ProcessRemindersResult.php
    MarkReminderResponsesAction.php
    ProcessIncomingWhatsAppMessageAction.php
    ProcessIncomingTelegramMessageAction.php
    InterpretIncomingMessageAction.php
    ProcessWhatsAppStatusUpdateAction.php
    CreateOrderFromAIInterpretationAction.php
    ReviewOrderAction.php
  Services/
    Messaging/
      MessageStatus.php
    WhatsApp/
      WhatsAppService.php
      WhatsAppWebhookParser.php
      WhatsAppStatusNormalizer.php
    Telegram/
      TelegramService.php
      TelegramWebhookParser.php
      TelegramStatusNormalizer.php
    AI/
      AIOrderInterpreterService.php
      AIJsonValidator.php
      AiContext.php
      AiResponse.php
      OpenAiCompatibleClient.php
      Contracts/
        AiClient.php
      Prompts/
        OrderInterpretationPrompt.php
  Support/
    PhoneNumber.php
    ReminderStatus.php
  Console/
    Commands/
      MakeUserCommand.php
      MessagingRegisterWebhookCommand.php
      SendRemindersCommand.php
  Observers/
    MessageObserver.php
  Models/
    Client.php
    Order.php
    Message.php
    AIInterpretation.php
    ReminderLog.php
    Offer.php
  Http/
    Controllers/
      Admin/
      Webhooks/
        WhatsAppWebhookController.php
        TelegramWebhookController.php
  routes/
    webhooks.php
```
