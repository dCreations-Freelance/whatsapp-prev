# Modelo Entidad-Relación

## Resumen

Este documento define las entidades principales del MVP y sus relaciones.

El modelo está diseñado para un sistema de preventa por WhatsApp/Telegram con IA, revisión humana y sin integración ERP en la primera versión.

## Diagrama ER en texto

```txt
┌──────────────┐
│ users        │
├──────────────┤
│ id PK        │
│ name         │
│ email        │
│ password     │
│ role         │
│ is_active    │
└──────┬───────┘
       │ 1
       │ revisa
       │ N
┌──────▼───────┐
│ orders       │
├──────────────┤
│ id PK        │
│ client_id FK │
│ reviewed_by  │
│ status       │
│ source       │
│ original_msg │
│ ai_summary   │
│ interpreted  │
│ final_order  │
│ human_notes  │
│ reviewed_at  │
└──────┬───────┘
       │ 1
       │ tiene
       │ N
┌──────▼──────────────┐
│ ai_interpretations  │
├─────────────────────┤
│ id PK               │
│ order_id FK         │
│ client_id FK        │
│ input_context       │
│ input_text          │
│ output_json         │
│ intent              │
│ confidence          │
│ needs_human_review  │
│ warnings            │
└─────────────────────┘

┌──────────────┐        1                 N       ┌────────────────────┐
│ clients      │──────────────────────────────────▶│ messages           │
├──────────────┤                                   ├────────────────────┤
│ id PK        │                                   │ id PK              │
│ name         │                                   │ client_id FK       │
│ phone        │                                   │ provider           │
│ provider_chat│                                   │ direction          │
│ visit_day    │                                   │ provider_msg_id    │
│ usual_order  │                                   │ message_type       │
│ consent      │                                   │ template_name      │
│ is_active    │                                   │ body               │
│ last_contact │                                   │ status             │
└──────┬───────┘                                   │ sent_at            │
        │ 1                                         │ received_at        │
        │                                           └────────────────────┘
        │
        │ N
┌──────▼────────┐
│ orders        │
└───────────────┘

┌──────────────┐        1                 N       ┌────────────────┐
│ clients      │──────────────────────────────────▶│ reminder_logs  │
└──────────────┘                                   ├────────────────┤
                                                   │ id PK          │
                                                   │ client_id FK   │
                                                   │ reminder_type  │
                                                   │ status         │
                                                   │ scheduled_for  │
                                                   │ sent_at        │
                                                   └────────────────┘

┌──────────────┐        N                 N       ┌──────────────┐
│ clients      │──────────────────────────────────│ offers       │
└──────────────┘           client_offer           ├──────────────┤
                                                   │ id PK        │
                                                   │ title        │
                                                   │ description  │
                                                   │ starts_at    │
                                                   │ ends_at      │
                                                   │ is_active    │
                                                   └──────────────┘

┌──────────────┐
│ settings     │
├──────────────┤
│ id PK        │
│ key          │
│ value        │
└──────────────┘
```

## Relaciones

### users 1:N orders

Un usuario interno puede revisar muchos pedidos.

`orders.reviewed_by` referencia a `users.id`.

### clients 1:N messages

Un cliente puede tener muchos mensajes enviados y recibidos, en cualquier proveedor.

`messages.client_id` referencia a `clients.id`.

### clients.provider_chat_id

`clients.provider_chat_id` guarda el identificador del chat del proveedor (por ejemplo, el `chat_id` numerico de Telegram). Es independiente de `clients.phone` (que sigue siendo el telefono real) y se rellena manualmente desde el panel.

### clients 1:N orders

Un cliente puede tener muchos pedidos generados.

`orders.client_id` referencia a `clients.id`.

### orders 1:N ai_interpretations

Un pedido puede tener una o varias interpretaciones de IA, aunque en el MVP normalmente tendrá una.

`ai_interpretations.order_id` referencia a `orders.id`.

### clients 1:N ai_interpretations

Una interpretación también queda vinculada al cliente para facilitar trazabilidad.

`ai_interpretations.client_id` referencia a `clients.id`.

### clients 1:N reminder_logs

Un cliente puede recibir muchos recordatorios.

`reminder_logs.client_id` referencia a `clients.id`.

### clients N:M offers

Un cliente puede tener varias ofertas aplicables y una oferta puede aplicar a varios clientes.

Tabla intermedia: `client_offer`.

### settings

Entidad independiente para configuración global.

## Cardinalidades resumidas

| Relación | Cardinalidad | Descripción |
|---|---:|---|
| users -> orders | 1:N | Un usuario revisa muchos pedidos |
| clients -> messages | 1:N | Un cliente tiene muchos mensajes (cualquier proveedor) |
| clients -> orders | 1:N | Un cliente tiene muchos pedidos |
| orders -> ai_interpretations | 1:N | Un pedido puede tener varias interpretaciones |
| clients -> reminder_logs | 1:N | Un cliente recibe muchos recordatorios |
| clients -> offers | N:M | Ofertas aplicables por cliente |

## Tablas recomendadas para el MVP

Imprescindibles:

- users
- clients
- messages
- orders
- ai_interpretations
- reminder_logs
- settings

Opcionales en MVP:

- offers
- client_offer

## Decisión sobre productos

Para el MVP no se crea una tabla `products` salvo que el cliente entregue un catálogo claro.

El pedido habitual se guarda como texto libre en `clients.usual_order` y el pedido final como texto/JSON editable en `orders.final_order`.

Esta decisión reduce complejidad y permite validar el sistema antes de modelar catálogo, precios, stock o unidades.
