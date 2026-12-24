# Contexto para agentes — App Proveedores

**Fuente unica:** este directorio en `api-proveedores`. No hay documentacion de dominios en `app-proveedores`.

Este ecosistema (`api-proveedores` + `app-proveedores`) tiene **dominios de negocio aislados**. Cohabitan en el mismo monorepo, pero **no deben mezclarse** al implementar o refactorizar.

> **Futuro:** hay intencion de dividirlos en apps independientes. Aun no esta definido. Mientras tanto, tratar cada dominio como caso aislado.

## Dominios de negocio

| Dominio | Carpeta | Que es | Que no es |
|---------|---------|--------|-----------|
| **Catalogo** | [catalogo/](./catalogo/) | Productos, categorias (por empresa), familias OPUS globales, marcas, unidades globales, stock sucursal, import CSV; lectura publica `/public/catalogo` | No es SP ni presupuestos ni cotizador |
| **Solicitudes de pago** | [solicitudes-pago/](./solicitudes-pago/) | SP/SPP, facturas, comprobantes, OC a SP, empresas constructoras | No es catalogo ni presupuestos |
| **Presupuestos** | [presupuestos/](./presupuestos/) | Presupuestos multi-giro, PDF, cartera, monedas MXN/USD/EUR; cobro roadmap (Plus / pasarelas) | No es SP ni catalogo de productos |
| **Cotizaciones** | [cotizaciones/](./cotizaciones/) | Solicitud publica de cotizacion (cotizador), inbox NexProv, PDF, respuesta email/WhatsApp | No es SP ni presupuestos ni legacy `cotizaciones` Construcc |
| **Proyectos** | [proyectos/](./proyectos/) | Espacio multiempresa del encargo; invitaciones; contenedor de contratos y producción | No es PPTOs ni SPP (apartados UI sin FK fina en v1) |
| **Control de calidad** | [control-calidad/](./control-calidad/) | Contratos bajo proyecto (API `contratos`) y producción: pieza terminada, avance y autorización | Solo existe dentro de un proyecto; no es catálogo/SP/PPTOs |
| **Validación de documentos** | [validacion-documentos/](./validacion-documentos/) | Documentos certificados, certificado QR y consulta pública del PDF original | No es el módulo Presupuestos, cotización ni perfil público |

La UI Angular se describe en cada dominio en `front.md`, pero el codigo vive en `app-proveedores`.

## Regla anti-mezcla (obligatoria)

1. **Identifica el dominio** antes de tocar codigo.
2. **No importes** modelos, servicios ni flujos de otro dominio salvo lo listado en [cross-domain.md](./cross-domain.md).
3. Si una tarea parece cruzar dominios, **pregunta o documenta** la relacion; no asumas puente (p. ej. presupuesto a SP **no existe**).
4. Auth, `proveedor_id`, ApiResponse y **gestion de usuarios/roles** son **plataforma compartida** (core), no un dominio de negocio. Ver [platform-shared.md](./platform-shared.md) y [platform-users-roles.md](./platform-users-roles.md).

## Lectura rapida por tarea

| Si trabajas en… | Empieza por |
|-----------------|-------------|
| Productos / categorias / marcas / import | `@docs/context/catalogo/overview.md` |
| SP, facturas, pagos, OC, Construcciones | `@docs/context/solicitudes-pago/overview.md` |
| Presupuestos, PDF, cartera, enlace publico | `@docs/context/presupuestos/overview.md` |
| Cotizador publico / inbox NexProv / respuesta WA-email | `@docs/context/cotizaciones/overview.md` |
| Proyectos (espacio / invitaciones) | `@docs/context/proyectos/overview.md` |
| Contratos / producción / control de calidad (bajo proyecto) | `@docs/context/control-calidad/overview.md` |
| Sello / validación pública de documentos | `@docs/context/validacion-documentos/overview.md` |
| Usuarios, roles, matriz de acceso por rol (MVP) | `@docs/context/platform-users-roles.md` |
| **Varias empresas por cuenta** (empresa activa, selector, notificaciones) | `@docs/context/platform-multiempresa.md` |
| Auth / registro empresa / shell / ApiResponse / métricas plataforma / **perfil público** / **ajuste de imagen (crop)** | `@docs/context/platform-shared.md` |
| **Apps cliente** (header, `user_client_apps`, login por app) | `@docs/context/platform-client-apps.md` |
| Login social (Google / Socialite) | `@docs/context/platform-auth-socialite.md` |
| Hay relacion entre dominios? | `@docs/context/cross-domain.md` |

## Repos

| Repo | Rol |
|------|-----|
| `api-proveedores` | API Laravel + **este contexto** |
| `app-proveedores` | Angular + Ionic PWA (sin docs de dominio) |

Patrones de codigo: `NORMAS_DESARROLLO.md` (raiz del ecosistema) y `.cursor/rules/` de cada repo.
