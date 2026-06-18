# Sistema de preventa por WhatsApp/Telegram con IA

Aplicación web interna para automatizar recordatorios de pedidos recurrentes por WhatsApp o Telegram, interpretar respuestas con IA y preparar pedidos para revisión humana.

## Objetivo

Reducir el trabajo manual de preventa con clientes recurrentes, manteniendo siempre una revisión humana antes de validar cualquier pedido.

## Stack propuesto

- Laravel
- PHP 8.3+
- MySQL/MariaDB
- Laravel Scheduler
- Laravel Queues
- WhatsApp Business Cloud API
- Telegram Bot API
- OpenAI API o Gemini API
- Docker

## MVP

- Importación de clientes desde Excel/CSV.
- Envío automático de recordatorios.
- Segundo recordatorio si no hay respuesta.
- Recepción de respuestas por webhook.
- Interpretación de pedidos mediante IA.
- Panel interno para revisión humana.
- Sin ERP, sin stock, sin facturación y sin confirmación automática.
