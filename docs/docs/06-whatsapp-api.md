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

Clase: `WhatsAppService`

Responsabilidades:

- Enviar plantilla de primer recordatorio.
- Enviar plantilla de segundo recordatorio.
- Procesar respuesta recibida.
- Registrar ID de mensaje de WhatsApp.
- Registrar errores.
- Normalizar estados.

## Variables de entorno

```env
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_BUSINESS_ACCOUNT_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_API_VERSION=v20.0
```
