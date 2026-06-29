# Sistema de preventa por WhatsApp/Telegram con IA

Aplicacion web interna para automatizar recordatorios de pedidos recurrentes por WhatsApp o Telegram, interpretar respuestas con IA y preparar pedidos para revision humana.

## Stack

- Laravel 13 (PHP 8.3+)
- MariaDB 11.4 / MySQL
- WhatsApp Business Cloud API
- Telegram Bot API
- Docker Compose para entorno local
- Laravel Scheduler para los recordatorios

## Arranque rapido (Docker)

```bash
cp app/.env.example app/.env
docker compose -f app/docker-compose.yml --project-directory app up -d --build
docker compose -f app/docker-compose.yml --project-directory app exec app php artisan key:generate
docker compose -f app/docker-compose.yml --project-directory app exec app php artisan migrate --seed
```

Panel: <http://localhost:8080>

Credenciales por defecto: `admin@preventa.test` / `admin1234`.

## Scheduler (recordatorios automaticos)

El servicio `preventa_scheduler` ejecuta `php artisan schedule:work` en bucle. Levanta los contenedores y el scheduler queda activo:

```bash
docker compose -f app/docker-compose.yml --project-directory app up -d scheduler
```

Comandos utiles:

```bash
# Ver las tareas programadas
docker compose -f app/docker-compose.yml --project-directory app exec app php artisan schedule:list

# Lanzar el primer recordatorio del lunes en modo dry-run
docker compose -f app/docker-compose.yml --project-directory app exec app php artisan preventa:reminders --day=monday --stage=first --dry-run

# Lanzar el segundo recordatorio manualmente
docker compose -f app/docker-compose.yml --project-directory app exec app php artisan preventa:reminders --stage=second
```

Configuracion en `app/.env`:

```env
APP_TIMEZONE=Europe/Madrid
REMINDERS_FIRST_HOUR=09:00
REMINDERS_SECOND_HOUR=14:00
REMINDERS_GAP_HOURS=4
```

## Estructura

```
.
├── app/                 # Proyecto Laravel
├── docs/                # Documentacion del proyecto
├── opencode.json        # Configuracion de opencode (subagentes)
├── TODOs.md             # Plan de fases y tareas del MVP
└── README.md
```

Documentacion detallada en `docs/docs/`:

- `01-contexto-proyecto.md` y `02-prd-mvp.md` — que es y para que sirve.
- `03-alcance-fases.md` — fases del MVP y estado.
- `05-modelo-datos.md` — esquema de la base de datos.
- `06-mensajeria.md` — mensajeria multi-proveedor y recordatorios automaticos.
- `09-arquitectura-tecnica.md` — arquitectura del backend.

## Tests

```bash
cd app
vendor/bin/pint --test
php artisan test
```

## Produccion

Para produccion el scheduler de Docker es solo valido en desarrollo. Sustituir por un cron real:

```cron
* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1
```
