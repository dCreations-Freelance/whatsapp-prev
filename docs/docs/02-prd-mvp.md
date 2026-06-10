# PRD - MVP Sistema de preventa por WhatsApp con IA

## Objetivo del MVP

Crear una plataforma web interna que permita gestionar clientes recurrentes, enviar recordatorios automáticos por WhatsApp, recibir respuestas, interpretarlas con IA y preparar pedidos para revisión humana.

## Usuarios principales

### Administrador

Persona encargada de gestionar clientes, revisar respuestas, validar pedidos y consultar el estado del sistema.

### Operador interno

Usuario que revisa pedidos generados por IA y los introduce manualmente en el sistema actual de la empresa.

### Cliente final

Cliente recurrente que recibe mensajes por WhatsApp y responde confirmando, modificando, cancelando o consultando su pedido.

### Sistema automático

Procesos internos que envían recordatorios, reciben mensajes, interpretan respuestas y generan pedidos pendientes de revisión.

## Funcionalidades incluidas

### Gestión de clientes

- Crear cliente.
- Editar cliente.
- Activar o desactivar cliente.
- Importar clientes desde Excel/CSV.
- Guardar nombre, teléfono, día fijo, pedido habitual y observaciones.
- Consultar historial de mensajes y pedidos.

### WhatsApp

- Enviar primer recordatorio automático.
- Enviar segundo recordatorio si no hay respuesta.
- Recibir respuestas mediante webhook.
- Registrar mensajes enviados, recibidos, entregados y con error.

### IA

- Interpretar respuesta del cliente.
- Detectar confirmación del pedido habitual.
- Detectar modificación del pedido.
- Detectar cancelación.
- Detectar preguntas o dudas.
- Marcar mensajes ambiguos.
- Generar JSON estructurado.

### Panel de revisión

- Ver pedidos pendientes.
- Ver mensaje original del cliente.
- Ver interpretación de IA.
- Editar pedido generado.
- Aprobar pedido.
- Marcar pedido como dudoso.
- Descartar pedido.

### Configuración

- Hora de envío del primer recordatorio.
- Tiempo hasta segundo recordatorio.
- Plantillas de WhatsApp.
- Parámetros básicos de IA.

## Fuera del MVP

- Integración con ERP.
- Facturación.
- Gestión de stock.
- Pagos.
- Aplicación móvil.
- Multiempresa.
- Chatbot autónomo.
- Confirmación automática de pedidos.
- Respuestas comerciales complejas.
- Gestión avanzada de precios.

## Criterios de éxito

- El sistema permite importar clientes.
- El sistema envía recordatorios correctamente.
- Las respuestas entran por webhook.
- La IA devuelve una interpretación estructurada.
- El pedido queda en revisión humana.
- El usuario puede aprobar, editar o descartar el pedido.
- El proceso reduce trabajo manual sin perder control.
