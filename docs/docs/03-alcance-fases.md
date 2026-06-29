# Alcance y fases

## Fase 1 - Base del sistema

- Crear proyecto Laravel.
- Configurar autenticación.
- Crear layout interno.
- Crear dashboard inicial.
- Crear CRUD de clientes.
- Crear importación desde Excel/CSV.
- Crear modelo inicial de pedidos.

## Fase 2 - WhatsApp

- Configurar credenciales de WhatsApp Business Cloud API.
- Crear servicio WhatsAppService.
- Crear envío de plantillas.
- Crear webhook de verificación.
- Crear webhook de recepción de mensajes.
- Registrar mensajes enviados y recibidos.
- Registrar estados de entrega y errores.

## Fase 2.1 - Arquitectura multi-proveedor + Telegram

- Interfaz `MessagingService` con WhatsAppService y TelegramService.
- Refactor de `whatsapp_messages` a tabla multi-proveedor `messages`.
- Identificador `provider_chat_id` en `clients` para vincular chats de Telegram.
- Comando artisan para registrar el webhook en Telegram.
- Tests con payloads de ejemplo.

## Fase 3 - Recordatorios

- Crear comando programado diario. ✅
- Buscar clientes con visita/pedido ese día. ✅
- Enviar primer recordatorio. ✅
- Registrar envío. ✅
- Detectar clientes sin respuesta. ✅
- Enviar segundo recordatorio. ✅
- Marcar como no respondido si no hay respuesta posterior. ✅

Detalle en `06-mensajeria.md` (seccion "Recordatorios automaticos").

## Fase 4 - IA

- Crear AIOrderInterpreterService. ✅
- Diseñar prompt de interpretación. ✅
- Enviar contexto del cliente a la IA. ✅
- Validar salida JSON. ✅
- Guardar interpretación bruta y normalizada. ✅
- Crear pedido pendiente de revisión. ✅

Detalle en `07-ia-pedidos.md` (incluye integracion con OpenCode Go, esquema JSON y manejo de errores).

## Fase 5 - Revisión humana

- Crear bandeja de pedidos pendientes.
- Crear vista de revisión.
- Permitir editar pedido interpretado.
- Permitir aprobar pedido.
- Permitir descartar pedido.
- Permitir marcar pedido como dudoso.

## Fase 6 - Ajustes finales

- Logs.
- Validaciones.
- Tratamiento de errores.
- Pruebas con datos reales.
- Documentación de uso.
- Revisión de seguridad básica.

## Posibles fases futuras

- Catálogo de productos estructurado.
- Gestión avanzada de ofertas.
- Integración con ERP.
- Integración con facturación.
- Confirmación automática bajo reglas.
- Roles avanzados.
- Dashboard avanzado.
- Portal de cliente.
