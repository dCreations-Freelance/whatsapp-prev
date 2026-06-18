# TODOs

Proyecto: sistema interno de preventa por WhatsApp/Telegram con IA.

Regla central del MVP: la IA no confirma pedidos automaticamente; todo pedido generado queda pendiente de revision humana.

## Fase 0 - Entorno

- [x] Crear proyecto Laravel dentro de `app`.
- [x] Configurar Docker propio sin Laravel Sail.
- [x] Configurar servicios Docker: PHP-FPM, Nginx y MariaDB.
- [x] Configurar `.env.example` para entorno local Docker.
- [x] Instalar Laravel Breeze con Blade.
- [x] Crear layout inicial de panel interno.
- [x] Validar arranque completo con Docker.
- [x] Documentar comandos finales de uso local.

## Fase 1 - Base Del Sistema

- [x] Crear dashboard inicial protegido por login.
- [x] Crear navegacion principal: Dashboard, Clientes, Pedidos, Mensajes, Importar y Configuracion.
- [x] Crear modelos base del MVP.
- [x] Crear migraciones base del MVP.
- [x] Crear servicios base de WhatsApp e IA.
- [x] Crear acciones base de negocio.
- [x] Crear seed de usuario administrador inicial.
- [x] Revisar bloqueo de usuarios inactivos.

## Fase 1.1 - Gestion De Usuarios

- [x] Crear comando Artisan `make:user` para CLI.
- [x] Crear CRUD de usuarios en panel interno.
- [x] Proteger rutas de usuarios solo para rol admin.
- [x] Bloquear eliminacion/desactivacion del admin inicial (admin@preventa.test).
- [x] Password opcional en edicion (mantiene la actual si se deja vacia).
- [x] Enlace "Usuarios" en sidebar visible solo para admins.

## Fase 2 - Clientes

- [x] Crear CRUD de clientes.
- [x] Validar nombre obligatorio.
- [x] Validar telefono obligatorio y formato.
- [x] Validar dia fijo de visita/pedido.
- [x] Gestionar consentimiento.
- [x] Activar/desactivar clientes.
- [x] Crear detalle de cliente con historial de mensajes y pedidos.

## Fase 3 - Importacion Desde Excel/CSV

- [x] Definir columnas esperadas.
- [x] Crear subida de archivo.
- [x] Crear vista previa.
- [x] Validar filas con errores.
- [x] Detectar telefonos duplicados.
- [x] Confirmar importacion.
- [x] Registrar errores de importacion.

## Fase 3.1 - Observabilidad Y Logs

- [x] Crear visor de logs interno protegido por login.
- [x] Restringir visor de logs solo a usuarios admin.
- [x] Mostrar ultimas lineas de `storage/logs/laravel.log`.
- [x] Permitir filtrar por nivel: error, warning, info, debug.
- [x] Permitir busqueda por texto.
- [x] Mostrar fecha, nivel, mensaje y contexto cuando sea posible.
- [x] Anadir enlace "Logs" al sidebar solo para admins.
- [x] Evitar cargar archivos enormes completos en memoria.
- [x] Crear tests de acceso admin/operator.

## Fase 4 - Pedidos

- [x] Crear bandeja de pedidos pendientes.
- [x] Crear vista de revision de pedido.
- [x] Mostrar pedido habitual, mensaje original e interpretacion IA.
- [x] Permitir editar pedido final.
- [x] Aprobar pedido.
- [x] Marcar pedido como dudoso.
- [x] Descartar pedido.
- [x] Registrar usuario y fecha de revision.

## Fase 5 - WhatsApp

- [x] Configurar credenciales reales de WhatsApp Business Cloud API.
- [x] Crear envio real de plantilla de primer recordatorio.
- [x] Crear envio real de plantilla de segundo recordatorio.
- [x] Crear webhook de verificacion.
- [x] Crear webhook de recepcion de mensajes.
- [x] Registrar estados: enviado, entregado, leido y error.
- [x] Normalizar errores de WhatsApp.
- [x] Crear tests con payloads de ejemplo.

## Fase 5.1 - Arquitectura Multi-Proveedor + Telegram

- [x] Crear interfaz `App\Contracts\MessagingService` con métodos: `sendMessage`, `sendFirstReminder`, `sendSecondReminder`.
- [x] Refactorizar `WhatsAppService` para que implemente `MessagingService`.
- [x] Crear migración para hacer `whatsapp_messages` multi-proveedor: añadir columna `provider`, renombrar `whatsapp_message_id` -> `provider_message_id`.
- [x] Actualizar modelo `WhatsAppMessage` para reflejar los cambios de esquema.
- [x] Configurar binding del contenedor en `AppServiceProvider` según variable de entorno `MESSAGING_PROVIDER`.
- [x] Añadir configuración de Telegram en `config/services.php` y `.env.example`.
- [x] Actualizar documentación y referencias a "WhatsApp" en vistas para ser multi-proveedor.
- [x] Crear `App\Services\Telegram\TelegramService` implementando `MessagingService`.
- [x] Implementar `sendMessage` mediante Bot API: `POST https://api.telegram.org/bot<TOKEN>/sendMessage`.
- [x] Obtener `chat_id` desde el campo `phone` del cliente (asumir que es el chat ID o vincularlo).
- [x] Crear `App\Services\Telegram\TelegramWebhookParser` para parsear updates de Telegram.
- [x] Crear ruta pública `POST /api/webhook/telegram` para recibir mensajes entrantes.
- [x] Registrar webhook en Telegram mediante `setWebhook` (comando Artisan o script).
- [x] Vincular `chat_id` de Telegram con el cliente (flujo de vinculación o asignación manual).
- [x] Crear tests con payloads de ejemplo de Telegram.

## Fase 6 - Recordatorios

- [ ] Crear comando programado diario.
- [ ] Buscar clientes activos con visita/pedido ese dia.
- [ ] Excluir clientes sin consentimiento aprobado.
- [ ] Enviar primer recordatorio.
- [ ] Detectar clientes sin respuesta.
- [ ] Enviar segundo recordatorio.
- [ ] Marcar no respondido si sigue sin respuesta.
- [ ] Configurar Laravel Scheduler en Docker/cron.

## Fase 7 - IA

- [ ] Configurar proveedor IA real.
- [ ] Crear prompt base de interpretacion.
- [ ] Enviar contexto del cliente a IA.
- [ ] Validar salida JSON.
- [ ] Detectar confirmacion, modificacion, cancelacion, pregunta, ambiguedad e irrelevancia.
- [ ] Guardar interpretacion bruta y normalizada.
- [ ] Crear pedido pendiente de revision humana.
- [ ] Crear tests de interpretacion.

## Fase 8 - Panel Interno

- [ ] Completar dashboard con metricas reales.
- [ ] Completar listado de clientes con filtros.
- [ ] Completar listado de pedidos con filtros.
- [ ] Completar historial de mensajes.
- [ ] Completar configuracion de recordatorios.
- [ ] Completar configuracion basica de mensajeria (Telegram/WhatsApp) e IA.

## Fase 9 - Seguridad, Logs Y QA

- [ ] Revisar middleware `auth` en rutas privadas.
- [ ] Anadir logs para WhatsApp, IA y scheduler.
- [ ] Manejar errores externos sin romper el flujo.
- [ ] Revisar que no haya secretos en codigo.
- [ ] Ejecutar tests criticos.
- [ ] Ejecutar build frontend.
- [ ] Ejecutar Pint.

## Fuera Del MVP

- [ ] ERP.
- [ ] Stock.
- [ ] Facturacion.
- [ ] Pagos.
- [ ] Aplicacion movil.
- [ ] Multiempresa.
- [ ] Chatbot autonomo.
- [ ] Confirmacion automatica de pedidos.
- [ ] Catalogo estructurado de productos salvo decision explicita futura.
