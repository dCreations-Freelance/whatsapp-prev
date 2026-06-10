# Tareas para Codex

## Normas generales

- No implementar funcionalidades fuera del MVP.
- No inventar modelos no definidos.
- No añadir integración ERP.
- No añadir pagos.
- No añadir stock.
- Mantener código simple, claro y mantenible.
- Usar servicios para lógica externa.
- Añadir migraciones, modelos, controladores y vistas cuando aplique.
- Todo pedido generado por IA debe quedar pendiente de revisión humana.

## Tarea 1 - Crear estructura base

Crear proyecto Laravel con:

- autenticación;
- layout interno;
- dashboard vacío;
- navegación principal.

## Tarea 2 - Clientes

Crear CRUD de clientes con:

- nombre;
- teléfono;
- día de visita;
- pedido habitual;
- observaciones;
- consentimiento;
- activo/inactivo.

## Tarea 3 - Importación desde Excel

Crear importador de clientes desde Excel/CSV.

Validar:

- nombre obligatorio;
- teléfono obligatorio;
- día de visita obligatorio;
- formato de teléfono.

## Tarea 4 - Pedidos

Crear modelo de pedidos con estados:

- pending_review;
- reviewed;
- unclear;
- discarded;
- cancelled.

## Tarea 5 - Mensajes WhatsApp

Crear modelo de mensajes y servicio WhatsAppService.

## Tarea 6 - Webhook WhatsApp

Crear endpoint para recibir mensajes de WhatsApp.

## Tarea 7 - IA

Crear AIOrderInterpreterService.

Debe devolver JSON validado.

## Tarea 8 - Scheduler

Crear comando programado para enviar recordatorios.

## Tarea 9 - Panel de revisión

Crear pantalla para revisar pedidos generados por IA.

## Tarea 10 - Logs y seguridad

Añadir logs, gestión de errores y validaciones.
