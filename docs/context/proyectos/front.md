# Proyectos — Front

Pantallas previstas en `app-proveedores` (feature `proyecto-proveedor/`).

Ruta: `/pages/proveedor/proyectos/`.

Menú **Proyectos** (gerente / supervisor). Entrada principal a contratos/QC.

## Listado

Cards/tabla: nombre, estado, conteo de contratos, empresas. Buscar por nombre. CTA Nuevo proyecto en el subheader (`subheader-icon-btn--add`). Botón ℹ️ → tour `proyectos-listado` (busca, filtros, estados, card y acción + por separado).

## Formulario

Alta de proyecto. Guardar también en el subheader (icono save). Botón ℹ️ → tour `proyectos-formulario` (campos + Cancelar + Guardar cuerpo + Guardar subheader, cada uno un paso).

## Detalle = espacio

Cabecera con nombre del proyecto (contexto visible solo aquí). Subheader sin back; breadcrumb clicable; acciones contextuales (invitar / + contrato / editar-enviar-eliminar del contrato). Botón ℹ️ según vista:

| Vista | `guideKey` |
|-------|------------|
| Empresas | `proyectos-empresas` |
| Calidad | `proyectos-calidad` |
| Contratos (listado) | `contratos-pieza-listado` |
| Contratos (formulario) | `contratos-pieza-formulario` |
| Contratos (detalle) | `contratos-pieza-detalle` |

Apartados:

| Apartado | MVP |
|----------|-----|
| Contratos | Listado + alta bajo este proyecto |
| Control de calidad | Mismo flujo / tab hacia contratos |
| Presupuestos | Placeholder |
| SPP | Placeholder |

Invitar empresa (modal de búsqueda → `empresas-para-invitar` + `invitar`). Apartado Empresas: fichas con logo, nombre/razón social, RFC, representante, correo, teléfono y dirección (sin badge de estado de invitación; la creadora se marca en el encabezado). Grupo de participantes y «Invitaciones pendientes» (cancelar). Si la empresa activa tiene invitación pendiente, banner para contestar. Reinvitar desde filas `rechazado`.

Salir = volver al listado o menú (sin modo sticky global).

## Tutoriales

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, **un paso por elemento / acción**; los que no estén en el DOM se omiten.

| Clave | Alcance |
|-------|---------|
| `proyectos-listado` | búsqueda, filtros, KPIs estado, card, + nuevo |
| `proyectos-formulario` | nombre, descripción, plazo, cancelar, guardar (cuerpo y subheader) |
| `proyectos-empresas` | breadcrumb, menú, invitar, fichas (logo/meta), reinvitar, pendientes, cancelar invitación |
| `proyectos-calidad` | breadcrumb, menú, vacío calidad, ir a contratos |
| `contratos-pieza-*` | ver [control-calidad/front.md](../control-calidad/front.md) |

Implementación:

| Pieza | Ruta |
|-------|------|
| Claves / pasos | `app-proveedores/src/app/@theme/constants/proyectos-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/proyecto-tutorial.service.ts` |
| Marcadores | `data-tour="proyectos-…"` / `contratos-…` |

## Contratos

Listado, alta, edición y detalle viven **embebidos** en el detalle del proyecto (`/pages/proveedor/proyectos/:proyectoId` + query `nuevoContrato` / `editarContrato` / `contratoId`). Las rutas legacy `…/contratos/…` redirigen al hub.

Sin campo texto “nombre de proyecto” en el formulario del contrato: el contexto es la ruta / el shell del proyecto.

Detalle en [control-calidad/front.md](../control-calidad/front.md).
