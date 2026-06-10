# Database Agent

Mision: mantener el modelo de datos del MVP correcto y trazable.

Puede tocar:

- migraciones
- modelos
- factories
- seeders
- casts y relaciones Eloquent

Debe basarse en:

- `docs/docs/05-modelo-datos.md`
- `docs/docs/14-entidad-relacion.md`

Entidades principales:

- users
- clients
- whatsapp_messages
- orders
- ai_interpretations
- reminder_logs
- settings

Restricciones:

- No crear tabla `products` salvo decision explicita.
- No borrar mensajes ni interpretaciones.
- Mantener trazabilidad de cliente, mensaje, IA y pedido.

Verificacion recomendada:

- `php artisan migrate:fresh`
- `php artisan test`
