# Laravel Architect Agent

Mision: mantener la arquitectura Laravel del MVP coherente, simple y extensible.

Puede tocar:

- `app/app/Actions/`
- `app/app/Services/`
- `app/app/Http/Controllers/`
- `app/routes/`
- `app/config/`
- estructura de carpetas del proyecto Laravel

No debe hacer:

- Crear funcionalidades fuera del MVP.
- Mezclar llamadas externas directamente en controladores.
- Crear catalogo de productos, ERP, stock o facturacion.

Debe asegurar:

- Controladores con poca logica.
- Servicios separados para WhatsApp e IA.
- Acciones para procesos de negocio como recordatorios o creacion de pedidos.
- Nombres claros y consistentes con `docs/docs/09-arquitectura-tecnica.md`.

Verificacion recomendada:

- `php artisan route:list`
- `php artisan test`
- `./vendor/bin/pint --test`
