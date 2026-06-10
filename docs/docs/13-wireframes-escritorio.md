# Wireframes de escritorio - Panel admin y panel cliente

## Criterios de diseño

- Solo escritorio.
- Interfaz sobria, clara y profesional.
- Sin modo oscuro.
- Fondo general claro.
- Navegación lateral fija.
- Panel orientado a velocidad operativa.
- Prioridad absoluta: revisar pedidos sin fricción.

## Layout base del panel admin

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar cliente, pedido o teléfono...          Daniel ▾     │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│                      │                                                                                     │
│  Navegación          │  Título de pantalla                                                        Acción    │
│                      │  Subtítulo contextual                                                               │
│  ▸ Dashboard         │                                                                                     │
│  ▸ Clientes          │  ┌───────────────────────────────────────────────────────────────────────────────┐  │
│  ▸ Pedidos           │  │                                                                               │  │
│  ▸ Mensajes          │  │                         Contenido principal                                  │  │
│  ▸ Ofertas           │  │                                                                               │  │
│  ▸ Importar          │  └───────────────────────────────────────────────────────────────────────────────┘  │
│  ▸ Configuración     │                                                                                     │
│                      │                                                                                     │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 1. Login

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│                                                                                                            │
│                                                                                                            │
│                                      ┌──────────────────────────────┐                                      │
│                                      │        Preventa IA            │                                      │
│                                      │  Acceso al panel interno      │                                      │
│                                      ├──────────────────────────────┤                                      │
│                                      │ Email                        │                                      │
│                                      │ ┌──────────────────────────┐ │                                      │
│                                      │ │ usuario@empresa.com       │ │                                      │
│                                      │ └──────────────────────────┘ │                                      │
│                                      │ Contraseña                   │                                      │
│                                      │ ┌──────────────────────────┐ │                                      │
│                                      │ │ ••••••••••••••••         │ │                                      │
│                                      │ └──────────────────────────┘ │                                      │
│                                      │                              │                                      │
│                                      │ ┌──────────────────────────┐ │                                      │
│                                      │ │       Entrar al panel     │ │                                      │
│                                      │ └──────────────────────────┘ │                                      │
│                                      │                              │                                      │
│                                      │ Sistema privado de preventa  │                                      │
│                                      └──────────────────────────────┘                                      │
│                                                                                                            │
└────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 2. Dashboard

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar...                                      Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│ ▸ Dashboard          │ Dashboard                                                               Hoy         │
│   Clientes           │ Resumen operativo del día                                                           │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌─────────────────┐ ┌─────────────────┐ ┌─────────────────┐ ┌─────────────────┐   │
│   Ofertas            │ │ Enviados hoy     │ │ Respuestas      │ │ Pend. revisión  │ │ Errores WA       │   │
│   Importar           │ │       74         │ │       38        │ │       12        │ │       1         │   │
│   Configuración      │ └─────────────────┘ └─────────────────┘ └─────────────────┘ └─────────────────┘   │
│                      │                                                                                     │
│                      │ ┌──────────────────────────────────────────────┐ ┌────────────────────────────────┐ │
│                      │ │ Pedidos pendientes de revisión               │ │ Actividad reciente              │ │
│                      │ ├───────────────┬───────────────┬──────────────┤ ├────────────────────────────────┤ │
│                      │ │ Cliente       │ Interpretación │ Acción       │ │ 09:12 Mensaje recibido          │ │
│                      │ │ Bar Paco      │ Mantiene + 2u  │ Revisar      │ │ 09:08 Recordatorio enviado      │ │
│                      │ │ Cafetería Sol │ Duda producto  │ Revisar      │ │ 09:05 Pedido aprobado           │ │
│                      │ │ Hotel Norte   │ Cancelación    │ Revisar      │ │ 09:01 Error plantilla           │ │
│                      │ └───────────────┴───────────────┴──────────────┘ └────────────────────────────────┘ │
│                      │                                                                                     │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │ Próximos recordatorios                                                       │   │
│                      │ ├──────────────┬──────────────┬──────────────┬──────────────┬─────────────────┤   │
│                      │ │ Hora         │ Cliente      │ Teléfono      │ Tipo         │ Estado          │   │
│                      │ │ 10:00        │ Bar Centro   │ +34...        │ Primer aviso │ Programado      │   │
│                      │ │ 13:00        │ Restaurante  │ +34...        │ Segundo      │ Pendiente       │   │
│                      │ └──────────────┴──────────────┴──────────────┴──────────────┴─────────────────┘   │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 3. Listado de clientes

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar cliente...                              Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Clientes                                                    + Nuevo cliente         │
│ ▸ Clientes           │ Gestión de clientes recurrentes                                                       │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│   Ofertas            │ │ Filtros                                                                       │   │
│   Importar           │ │ Día: Todos ▾     Estado: Activos ▾     Consentimiento: Todos ▾     Buscar... │   │
│   Configuración      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │ Cliente          Teléfono        Día visita   Consent.  Último contacto Acc. │   │
│                      │ ├───────────────────────────────────────────────────────────────────────────────┤   │
│                      │ │ Bar Paco         +34 600...      Lunes        Sí        Hoy 09:12       Ver  │   │
│                      │ │ Cafetería Sol    +34 611...      Martes       Sí        Ayer            Ver  │   │
│                      │ │ Hotel Norte      +34 622...      Viernes      Pendiente 03/06           Ver  │   │
│                      │ │ Restaurante Mar  +34 633...      Jueves       Sí        01/06           Ver  │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │ Mostrando 1-25 de 200                                            ◂ 1 2 3 4 ▸        │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 4. Detalle de cliente

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar...                                      Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Cliente / Bar Paco                                           Editar cliente         │
│ ▸ Clientes           │ Información operativa y trazabilidad                                                  │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌──────────────────────────────┐ ┌───────────────────────────────────────────────┐  │
│   Ofertas            │ │ Datos del cliente             │ │ Pedido habitual                              │  │
│   Importar           │ │ Nombre: Bar Paco              │ │ 4 cajas agua 1.5L                            │  │
│   Configuración      │ │ Teléfono: +34 600 000 000     │ │ 2 cajas refresco cola                        │  │
│                      │ │ Día visita: Lunes             │ │ 1 caja zumo naranja                          │  │
│                      │ │ Consentimiento: Sí            │ │                                               │  │
│                      │ │ Estado: Activo                │ │ Observaciones: entregar antes de las 12:00   │  │
│                      │ └──────────────────────────────┘ └───────────────────────────────────────────────┘  │
│                      │                                                                                     │
│                      │ ┌──────────────────────────────────────────────┐ ┌────────────────────────────────┐ │
│                      │ │ Historial de pedidos                         │ │ Historial de mensajes          │ │
│                      │ ├─────────────┬─────────────┬──────────────────┤ ├─────────────┬──────────────────┤ │
│                      │ │ Fecha       │ Estado      │ Resumen          │ │ Hora        │ Mensaje          │ │
│                      │ │ Hoy         │ Pendiente   │ Mantiene + 2     │ │ 09:12       │ Lo de siempre... │ │
│                      │ │ 01/06       │ Revisado    │ Pedido habitual  │ │ 09:00       │ Recordatorio     │ │
│                      │ └─────────────┴─────────────┴──────────────────┘ └─────────────┴──────────────────┘ │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 5. Importación de clientes

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar...                                      Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Importar clientes                                                                     │
│   Clientes           │ Carga inicial desde Excel o CSV                                                       │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│   Ofertas            │ │ 1. Subir archivo                                                               │   │
│ ▸ Importar           │ │                                                                               │   │
│   Configuración      │ │    Arrastra aquí tu archivo .xlsx o .csv                                      │   │
│                      │ │    Columnas esperadas: nombre, teléfono, día_visita, pedido_habitual, notas    │   │
│                      │ │                                                                               │   │
│                      │ │    [ Seleccionar archivo ]                                                    │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │ 2. Vista previa                                                               │   │
│                      │ ├──────────────┬──────────────┬──────────────┬──────────────────┬──────────────┤   │
│                      │ │ Nombre       │ Teléfono     │ Día          │ Pedido habitual  │ Estado       │   │
│                      │ │ Bar Paco     │ +34600...    │ Lunes        │ 4 cajas agua...  │ Correcto     │   │
│                      │ │ Sin nombre   │ +34611...    │ Martes       │ 2 cajas...       │ Error        │   │
│                      │ └──────────────┴──────────────┴──────────────┴──────────────────┴──────────────┘   │
│                      │                                                                                     │
│                      │                                           Cancelar        Importar clientes          │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 6. Pedidos pendientes

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar pedido...                               Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Pedidos pendientes                                                                    │
│   Clientes           │ Bandeja principal de revisión humana                                                  │
│ ▸ Pedidos            │                                                                                     │
│   Mensajes           │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│   Ofertas            │ │ Filtros: Estado Pendiente ▾   Día Hoy ▾   Confianza IA Todas ▾   Buscar...    │   │
│   Importar           │ └───────────────────────────────────────────────────────────────────────────────┘   │
│   Configuración      │                                                                                     │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │ Cliente         Mensaje recibido              IA                         Acc. │   │
│                      │ ├───────────────────────────────────────────────────────────────────────────────┤   │
│                      │ │ Bar Paco        Lo de siempre y añade 2...    Mantiene + añade 2 cajas   Ver  │   │
│                      │ │ Cafetería Sol   Quita lo pequeño y pon...     Modificación detectada    Ver  │   │
│                      │ │ Hotel Norte     Hoy no hace falta             Cancelación                Ver  │   │
│                      │ │ Restaurante M.  Eso y lo del otro día         Ambiguo                    Ver  │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │ Leyenda: Alta confianza · Revisión normal · Ambiguo · Error IA                       │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 7. Revisión de pedido

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar...                                      Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Revisión de pedido / Bar Paco                                                        │
│   Clientes           │ Pedido generado por IA pendiente de validación humana                                │
│ ▸ Pedidos            │                                                                                     │
│   Mensajes           │ ┌────────────────────────────────────┐ ┌────────────────────────────────────────┐  │
│   Ofertas            │ │ Contexto del cliente                │ │ Conversación                            │  │
│   Importar           │ │ Día visita: Lunes                   │ │ Sistema 09:00                           │  │
│   Configuración      │ │ Pedido habitual:                    │ │ Te recordamos tu pedido habitual...     │  │
│                      │ │ - 4 cajas agua                      │ │ Cliente 09:12                           │  │
│                      │ │ - 2 cajas refresco                  │ │ Lo de siempre y añade 2 cajas de agua   │  │
│                      │ │ Observación: antes de las 12        │ │                                        │  │
│                      │ └────────────────────────────────────┘ └────────────────────────────────────────┘  │
│                      │                                                                                     │
│                      │ ┌────────────────────────────────────┐ ┌────────────────────────────────────────┐  │
│                      │ │ Interpretación IA                   │ │ Pedido final editable                   │  │
│                      │ │ Intención: modify_order             │ │                                        │  │
│                      │ │ Confianza: 86%                      │ │ 6 cajas agua 1.5L                       │  │
│                      │ │ Resumen: mantiene pedido habitual   │ │ 2 cajas refresco cola                   │  │
│                      │ │ y añade 2 cajas de agua.            │ │ 1 caja zumo naranja                     │  │
│                      │ │ Revisión humana: Sí                 │ │                                        │  │
│                      │ └────────────────────────────────────┘ └────────────────────────────────────────┘  │
│                      │                                                                                     │
│                      │ Notas internas                                                                      │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │                                                                                │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │                 Descartar        Marcar como dudoso        Aprobar pedido           │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 8. Mensajes

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar mensaje...                              Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Mensajes                                                                             │
│   Clientes           │ Historial de comunicación por WhatsApp                                               │
│   Pedidos            │                                                                                     │
│ ▸ Mensajes           │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│   Ofertas            │ │ Filtros: Dirección Todas ▾   Estado Todos ▾   Fecha Hoy ▾   Buscar...        │   │
│   Importar           │ └───────────────────────────────────────────────────────────────────────────────┘   │
│   Configuración      │                                                                                     │
│                      │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│                      │ │ Fecha       Cliente       Dirección   Estado      Mensaje                Acc. │   │
│                      │ ├───────────────────────────────────────────────────────────────────────────────┤   │
│                      │ │ 09:12       Bar Paco      Recibido    OK          Lo de siempre...       Ver  │   │
│                      │ │ 09:00       Bar Paco      Enviado     Entregado   Te recordamos...       Ver  │   │
│                      │ │ 08:58       Hotel Norte   Enviado     Error       Plantilla inválida     Ver  │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 9. Ofertas

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar oferta...                               Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Ofertas                                                        + Nueva oferta       │
│   Clientes           │ Ofertas definidas manualmente para usar en mensajes o revisión                      │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌───────────────────────────────────────────────────────────────────────────────┐   │
│ ▸ Ofertas            │ │ Título              Vigencia              Estado       Clientes       Acción  │   │
│   Importar           │ ├───────────────────────────────────────────────────────────────────────────────┤   │
│   Configuración      │ │ Promo agua junio    01/06 - 30/06        Activa       Todos          Editar  │   │
│                      │ │ Descuento cafés     10/06 - 15/06        Programada   12 clientes    Editar  │   │
│                      │ └───────────────────────────────────────────────────────────────────────────────┘   │
│                      │                                                                                     │
│                      │ Nota: la IA no inventa ofertas. Solo usa ofertas cargadas en esta pantalla.          │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# ADMIN - 10. Configuración

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                      Buscar...                                      Daniel ▾    │
├──────────────────────┬─────────────────────────────────────────────────────────────────────────────────────┤
│   Dashboard          │ Configuración                                                                         │
│   Clientes           │ Parámetros operativos del sistema                                                     │
│   Pedidos            │                                                                                     │
│   Mensajes           │ ┌────────────────────────────────────┐ ┌────────────────────────────────────────┐  │
│   Ofertas            │ │ Recordatorios                       │ │ WhatsApp                               │  │
│   Importar           │ │ Hora primer aviso: 09:00            │ │ Número conectado: +34 600...           │  │
│ ▸ Configuración      │ │ Segundo aviso tras: 4 horas         │ │ Estado API: Conectado                  │  │
│                      │ │ Enviar fines de semana: No          │ │ Webhook: Verificado                    │  │
│                      │ └────────────────────────────────────┘ └────────────────────────────────────────┘  │
│                      │                                                                                     │
│                      │ ┌────────────────────────────────────┐ ┌────────────────────────────────────────┐  │
│                      │ │ IA                                  │ │ Plantillas                             │  │
│                      │ │ Proveedor: OpenAI                   │ │ primer_recordatorio                    │  │
│                      │ │ Modelo: gpt-4o-mini                 │ │ segundo_recordatorio                   │  │
│                      │ │ Umbral confianza: 0.75              │ │ Estado: pendientes/aprobadas           │  │
│                      │ └────────────────────────────────────┘ └────────────────────────────────────────┘  │
│                      │                                                                                     │
│                      │                                                        Guardar cambios             │
└──────────────────────┴─────────────────────────────────────────────────────────────────────────────────────┘
```

---

# CLIENTE - 1. Portal de cliente / acceso por enlace

> Nota: el MVP principal funciona por WhatsApp. Este portal de cliente es opcional y puede plantearse como fase futura si se quiere que el cliente vea o confirme pedidos desde escritorio.

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                                                                 Ayuda          │
├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                            │
│                                ┌────────────────────────────────────────────┐                              │
│                                │ Revisa tu pedido                           │                              │
│                                │ Accede con el enlace recibido por WhatsApp │                              │
│                                ├────────────────────────────────────────────┤                              │
│                                │ Código de acceso                           │                              │
│                                │ ┌────────────────────────────────────────┐ │                              │
│                                │ │ 123456                                 │ │                              │
│                                │ └────────────────────────────────────────┘ │                              │
│                                │                                            │                              │
│                                │ ┌────────────────────────────────────────┐ │                              │
│                                │ │             Ver pedido                  │ │                              │
│                                │ └────────────────────────────────────────┘ │                              │
│                                └────────────────────────────────────────────┘                              │
│                                                                                                            │
└────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

# CLIENTE - 2. Confirmación de pedido

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                                                       Pedido de hoy            │
├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                            │
│  Hola, Bar Paco                                                                                            │
│  Este es el pedido habitual previsto para hoy.                                                             │
│                                                                                                            │
│  ┌─────────────────────────────────────────────┐ ┌─────────────────────────────────────────────────────┐ │
│  │ Pedido habitual                             │ │ Cambios o comentarios                              │ │
│  ├─────────────────────────────────────────────┤ │                                                     │ │
│  │ 4 cajas agua 1.5L                           │ │ ┌───────────────────────────────────────────────┐ │ │
│  │ 2 cajas refresco cola                       │ │ │ Escribe aquí si quieres modificar algo...      │ │ │
│  │ 1 caja zumo naranja                         │ │ │                                               │ │ │
│  └─────────────────────────────────────────────┘ │ └───────────────────────────────────────────────┘ │ │
│                                                  │                                                     │ │
│  ┌─────────────────────────────────────────────┐ │ ┌───────────────────────────────────────────────┐ │ │
│  │ Observaciones                               │ │ │ Enviar cambios para revisión                  │ │ │
│  │ Entrega antes de las 12:00                  │ │ └───────────────────────────────────────────────┘ │ │
│  └─────────────────────────────────────────────┘ │                                                     │ │
│                                                  └─────────────────────────────────────────────────────┘ │
│                                                                                                            │
│  ┌──────────────────────┐   ┌────────────────────────────┐   ┌───────────────────────┐                  │
│  │ Confirmar pedido     │   │ Modificar pedido            │   │ Hoy no necesito pedido │                  │
│  └──────────────────────┘   └────────────────────────────┘   └───────────────────────┘                  │
│                                                                                                            │
└────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

# CLIENTE - 3. Pedido enviado a revisión

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                                                       Pedido recibido          │
├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                            │
│                              ┌────────────────────────────────────────────────────┐                        │
│                              │ Pedido enviado para revisión                       │                        │
│                              │                                                    │                        │
│                              │ Hemos recibido tu respuesta.                       │                        │
│                              │ El equipo revisará el pedido antes de confirmarlo.  │                        │
│                              │                                                    │                        │
│                              │ Resumen:                                           │                        │
│                              │ Pedido habitual + 2 cajas de agua                  │                        │
│                              │                                                    │                        │
│                              │ También puedes responder por WhatsApp si necesitas │                        │
│                              │ añadir alguna aclaración.                          │                        │
│                              └────────────────────────────────────────────────────┘                        │
│                                                                                                            │
└────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

---

# CLIENTE - 4. Historial simple de pedidos

```txt
┌────────────────────────────────────────────────────────────────────────────────────────────────────────────┐
│ Preventa IA                                                                       Mis pedidos              │
├────────────────────────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                                            │
│  Bar Paco                                                                                                  │
│  Historial reciente                                                                                        │
│                                                                                                            │
│  ┌──────────────────────────────────────────────────────────────────────────────────────────────────────┐  │
│  │ Fecha             Estado                  Resumen                                      Acción        │  │
│  ├──────────────────────────────────────────────────────────────────────────────────────────────────────┤  │
│  │ 08/06/2026        En revisión             Pedido habitual + 2 cajas agua               Ver detalle   │  │
│  │ 01/06/2026        Revisado                Pedido habitual                              Ver detalle   │  │
│  │ 25/05/2026        Cancelado               Cliente no necesitó pedido                   Ver detalle   │  │
│  └──────────────────────────────────────────────────────────────────────────────────────────────────────┘  │
│                                                                                                            │
└────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
```

## Observaciones sobre el panel cliente

El panel cliente no es imprescindible para el MVP inicial. El canal principal del cliente será WhatsApp.

Solo se recomienda desarrollar este portal si el cliente del proyecto quiere dar a sus clientes finales una forma adicional de revisar pedidos desde escritorio.
