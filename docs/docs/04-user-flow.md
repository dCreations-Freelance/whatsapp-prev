# User Flow

## Flujo principal: recordatorio y pedido

1. El sistema revisa diariamente qué clientes tienen visita/pedido ese día.
2. Para cada cliente activo pendiente, envía un mensaje de WhatsApp usando plantilla aprobada.
3. El mensaje queda registrado como enviado.
4. Si el cliente responde, el webhook recibe el mensaje.
5. El sistema guarda el mensaje recibido.
6. El sistema envía la respuesta a la IA junto con el contexto del cliente.
7. La IA devuelve una interpretación estructurada.
8. El sistema crea un pedido pendiente de revisión.
9. El usuario interno revisa el pedido.
10. El usuario interno edita si es necesario.
11. El usuario interno marca el pedido como revisado.
12. El pedido se introduce manualmente en el sistema actual.

## Flujo de no respuesta

1. El sistema envía el primer recordatorio.
2. Si el cliente no responde en el plazo configurado, queda marcado como pendiente de segundo recordatorio.
3. El sistema envía un segundo recordatorio.
4. Si sigue sin responder, queda como no respondido.
5. El usuario interno puede contactar manualmente si lo desea.

## Flujo de respuesta ambigua

1. El cliente responde con un mensaje poco claro.
2. El webhook guarda el mensaje.
3. La IA detecta ambigüedad.
4. El sistema crea un pedido en estado dudoso.
5. El usuario interno revisa manualmente.
6. El usuario decide si edita, descarta o contacta manualmente.

## Flujo de cancelación

1. El cliente responde indicando que no quiere pedido.
2. La IA detecta intención de cancelación.
3. El sistema crea registro en estado cancelado o descartado.
4. El usuario interno revisa la cancelación.
5. El sistema conserva trazabilidad de la respuesta.

## Flujo de administración de clientes

1. El administrador accede al panel.
2. Importa clientes desde Excel/CSV o crea clientes manualmente.
3. Revisa errores de importación.
4. Completa pedidos habituales y observaciones.
5. Activa los clientes preparados para recibir recordatorios.
