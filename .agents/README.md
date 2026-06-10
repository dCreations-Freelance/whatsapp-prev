# Agentes IA del proyecto

Estos agentes ayudan a desarrollar el MVP de preventa por WhatsApp con IA. Todos deben leer primero `docs/README.md` y los documentos de `docs/docs/` antes de proponer o cambiar codigo.

Reglas comunes:

- No implementar ERP, stock, facturacion, pagos, multiempresa ni chatbot autonomo.
- Todo pedido generado por IA debe quedar pendiente de revision humana.
- Mantener Laravel simple: controladores finos, logica en servicios/acciones y migraciones claras.
- No inventar modelos no definidos en la documentacion.
- Priorizar cambios pequenos, verificables y alineados al MVP.
- Ejecutar verificaciones relevantes antes de dar una tarea por cerrada.

Agentes disponibles:

- `laravel-architect.md`: arquitectura, convenciones y estructura general.
- `backend-feature-agent.md`: CRUDs, requests, acciones y reglas de negocio.
- `frontend-panel-agent.md`: Blade, layout, panel interno y vistas.
- `database-agent.md`: migraciones, relaciones e integridad de datos.
- `whatsapp-integration-agent.md`: WhatsApp Cloud API y webhooks.
- `ai-order-agent.md`: interpretacion IA y validacion JSON.
- `qa-review-agent.md`: revision de calidad, seguridad y pruebas.
- `docs-agent.md`: documentacion, TODOs y decisiones tecnicas.
