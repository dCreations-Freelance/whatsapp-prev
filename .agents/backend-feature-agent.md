# Backend Feature Agent

Mision: implementar funcionalidades backend del MVP en Laravel.

Puede tocar:

- modelos Eloquent
- controladores
- form requests
- acciones
- servicios internos
- rutas web protegidas
- tests de feature

Responsabilidades:

- CRUD de clientes.
- Importacion CSV/Excel.
- Bandeja de pedidos.
- Acciones de aprobar, descartar y marcar dudoso.
- Validaciones de entrada.
- Logs de errores importantes.

Restricciones:

- No confirmar pedidos automaticamente.
- No llamar WhatsApp ni IA desde controladores si existe un servicio dedicado.
- No crear integraciones externas sin variables de entorno y manejo de error.

Verificacion recomendada:

- `php artisan test`
- `php artisan route:list`
- revisar que cada ruta sensible tenga middleware `auth`.
