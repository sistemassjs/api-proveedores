# Relaciones entre dominios

Los dominios de negocio son **aislados**. Este archivo lista solo lo que existe de verdad. Si no está aquí, **no inventes** un puente.

## Resumen

| De → A | ¿Relación de negocio? | Detalle |
|--------|------------------------|---------|
| Catálogo → SP | **No** | SP no usa `producto_id` ni líneas de catálogo |
| Catálogo productos → Presupuestos | **Lectura + snapshot** | El picker de PPTOs lista empresas `is_proveedor_catalogo` con productos `mostrar_en_catalogo_publico`. Al elegir se **copia** a `presupuesto_conceptos` (sin FK `producto_id`). Ver [catalogo/api.md](./catalogo/api.md#catálogo-empresas-picker-pptos) |
| Catálogo productos → Cotizaciones | **Lectura pública + snapshot** | Cotizador/tienda públicos (`/public/catalogo`, `/public/cotizador`) leen productos publicados. Al crear solicitud se **copia** a `solicitud_cotizacion_detalles` (FK `producto_id` nullable). Ver [cotizaciones/api.md](./cotizaciones/api.md) |
| Catálogo de conceptos (PPTOs) | **Propio de presupuestos** | Tabla `presupuesto_catalogo_conceptos`; no es el dominio Catálogo de productos |
| Feed admin `catalogo_publico_items` → PPTOs | **Deprecado** | Sustituido por productos publicados. Admin/import del feed: **plan de apagado** |
| Presupuestos → SP | **No** | No hay conversión presupuesto → SP. El cobro/finalización de presupuestos es **roadmap dentro de presupuestos** (cuentas + pasarelas), no el dominio SP |
| Cotizaciones → SP / Presupuestos | **No** | No hay conversión solicitud cotización → SP ni → presupuesto |
| Cotizaciones ↔ legacy `cotizaciones` | **No** | Entidad Construcc distinta; no reutilizar |
| SP → Catálogo | **No** | Endpoints de productos bajo `construcc/…` son otro dominio, mismo archivo de rutas |
| Cualquiera → Plataforma | **Sí** | Auth, `proveedor_id`, roles/usuarios (core), storage, notificaciones infra |
| Control de calidad → Catálogo / SP / Presupuestos / Cotizaciones | **No** | Contratos propios. Sin FK a productos, SP, presupuestos ni cotizaciones |
| Control de calidad → Plataforma | **Sí** | `proveedores` (empresa que genera y empresa cliente), `users`, storage, aviso app `gestion`. Lectura de la constancia fiscal, las cuentas bancarias y las tarjetas de presentación de la empresa de la ruta. Esa empresa puede capturar el encargado, los datos fiscales con su documento y las cuentas; el contrato no valida esos datos. El snapshot queda en el contrato. No abre un presupuesto |
| Proyectos → Control de calidad / contratos | **Sí (contenedor)** | Contrato exige `proyecto_id`. Solo existen dentro del proyecto. Ver [proyectos/](./proyectos/) |
| Proyectos → Presupuestos / SPP | **No (v1)** | Apartados UI previstos; sin FK ni conversión |
| Proyectos → Plataforma | **Sí** | `proveedores` (creador + invitados), `users`, notificaciones app `gestion` |
| Validación de documentos → Presupuestos / Cotizaciones / SP / Catálogo / Proyectos / Control de calidad | **No** | Sello propio. Sin FK a esos dominios. `proveedor_id` opcional solo como empresa de plataforma |

## Puente Catálogo → Presupuestos (v1)

Mecanismo: **solo lectura + snapshot** (mismo comportamiento UX que tenía el feed admin).

1. Cards de empresas = proveedores `is_proveedor_catalogo` con ≥1 producto `mostrar_en_catalogo_publico`.
2. Dentro de empresa → listado de esos productos; filtros avanzados **solo ahí**, taxonomía **OPUS** (familia/subfamilia); **sin** filtro marca.
3. Snapshot a la línea: `nombre`→`descripcion`, unidad de medida, `precio_base`, `imagen_principal`; cantidad la pone el usuario.
4. Sin FK a `productos`. El documento PPTO queda autónomo.
5. API: `GET /catalogo/empresas…` (`shared.php`). Sugerencias PPTOs origen `catalogo` leen productos (no `catalogo_publico_items`).

## Puente Catálogo → Cotizaciones (v1)

Mecanismo: **lectura pública + snapshot**.

1. Tienda: `GET /public/catalogo/empresas…` (sin auth).
2. Cotizador: empresas + `sugerencias?q=` + `POST …/solicitudes` (sin auth; una empresa por solicitud).
3. Snapshot a `solicitud_cotizacion_detalles` (nombre, unidad, precios, imagen, código); `producto_id` opcional.
4. En NexProv la empresa puede agregar productos **públicos o privados** del mismo proveedor y editar precios/cantidades.
5. Notificaciones de entrada: solo app `nexprov`.

## Acoplamientos suaves (no son puentes de negocio)

1. **Home / dashboard:** puede mostrar contadores o enlaces a más de un dominio. Solo navegación/UI.
2. **Métricas SP:** el dashboard de SP puede contar presupuestos como número suelto. No hay FK ni flujo.
3. **Palabra “catálogo” en presupuestos:** suele significar **cartera de clientes/receptores** o **catálogo de conceptos** Plus — no confundir con productos.
5. **Admin catálogo empresas:** gestiona productos reales (`/admin/catalogo-empresas` + import CSV). Reemplaza el feed `catalogo-publico` en el menú admin.

## Dependencia externa (solo SP)

- **API Construcciones:** órdenes de compra (consulta), webhooks de pago/rechazo, consumidor con ApiKey. Pertenece al dominio [solicitudes-pago](./solicitudes-pago/), no a plataforma genérica ni a los otros dos dominios.

## Futuro (apps independientes)

Si se dividen repos/apps, estas relaciones no deberían crecer. Evitar nuevas FKs o servicios compartidos entre catálogo, SP y presupuestos. El puente lectura+snapshot es el único permitido catálogo↔PPTOs.

**GestionPlus / NexProv:** dos PWAs, misma API; acceso por usuario en `user_client_apps`. Ver [platform-client-apps.md](./platform-client-apps.md). No es puente entre dominios de negocio.
