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
- validar webhook;
- guardar mensajes;
- lanzar interpretación IA;
- crear pedido pendiente.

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
    CreateOrderFromAIInterpretationAction.php
  Services/
    WhatsApp/
      WhatsAppService.php
      WhatsAppWebhookParser.php
    AI/
      AIOrderInterpreterService.php
      AIJsonValidator.php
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
```
