# Riesgos y decisiones

## Riesgo 1 - WhatsApp Business API

El cliente actualmente usa WhatsApp Business normal. Para automatizar mensajes será necesario configurar WhatsApp Business API oficial.

## Riesgo 2 - Consentimiento

El cliente debe asegurar que tiene consentimiento para enviar comunicaciones automatizadas por WhatsApp.

## Riesgo 3 - IA no determinista

La IA puede interpretar incorrectamente mensajes ambiguos. Por eso todos los pedidos generados deberán pasar por revisión humana.

## Riesgo 4 - Ofertas

Las ofertas pueden implicar comunicaciones comerciales. En el MVP solo se usarán ofertas previamente definidas y visibles para revisión.

## Riesgo 5 - Sin ERP

El sistema no se integrará con ERP en esta fase. El pedido revisado se introducirá manualmente en el sistema actual.

## Riesgo 6 - Plantillas rechazadas

Las plantillas de WhatsApp dependen de aprobación externa. Puede ser necesario ajustar textos.

## Riesgo 7 - Datos de Excel inconsistentes

Los datos importados pueden venir con teléfonos mal formateados, pedidos incompletos o clientes duplicados.

## Decisiones tomadas

- La IA no confirma pedidos automáticamente.
- El sistema empieza con importación desde Excel.
- El pedido habitual puede guardarse como texto en el MVP.
- Habrá panel web interno.
- Se usará revisión humana obligatoria.
- El segundo recordatorio será automático si no hay respuesta.
- La introducción final del pedido será manual.
