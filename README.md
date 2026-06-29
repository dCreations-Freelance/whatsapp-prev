# Sistema de preventa por WhatsApp/Telegram con IA

Aplicacion web interna para automatizar recordatorios de pedidos recurrentes por WhatsApp o Telegram, interpretar respuestas con IA y preparar pedidos para revision humana.

## Stack

- Laravel 13 (PHP 8.3+)
- MariaDB 11.4 / MySQL
- WhatsApp Business Cloud API
- Telegram Bot API
- OpenCode Go (IA, OpenAI-compatible)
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

## Configurar IA (OpenCode Go)

El sistema interpreta las respuestas de los clientes con un modelo de IA. Por defecto usa [OpenCode Go](https://opencode.ai/docs/es/go/) con `deepseek-v4-flash` (el mas economico, ~31.000 req cada 5h).

1. Suscribete a OpenCode Go y copia tu API key desde la consola de OpenCode Zen.
2. Anade la key a `app/.env`:

   ```env
   AI_API_KEY=sk-...
   ```

3. Opcional: cambia de proveedor sin tocar codigo. El cliente HTTP es OpenAI-compatible, asi que puedes apuntar a Together, Groq, OpenRouter, etc.:

   ```env
   AI_BASE_URL=https://api.together.xyz/v1
   AI_MODEL=meta-llama/Llama-3.1-8B-Instruct
   AI_API_KEY=sk-...
   ```

Si `AI_API_KEY` esta vacia, el sistema sigue funcionando: marca cada interpretacion como `unclear` con `needs_human_review=true` y los pedidos quedan en bandeja para gestion manual.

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
- `07-ia-pedidos.md` — integracion con OpenCode Go, prompt, esquema JSON.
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
