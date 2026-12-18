# Proyectos — Front

Pantallas previstas en `app-proveedores` (feature `proyecto-proveedor/`).

Ruta: `/pages/proveedor/proyectos/`.

Menú **Proyectos** (gerente / supervisor). Entrada principal a contratos/QC.

## Listado

Cards/tabla: nombre, estado, conteo de contratos, empresas. Buscar por nombre. CTA Nuevo proyecto.

## Detalle = espacio

Cabecera con nombre del proyecto (contexto visible solo aquí).

Apartados:

| Apartado | MVP |
|----------|-----|
| Contratos | Listado + alta bajo este proyecto |
| Control de calidad | Mismo flujo / tab hacia contratos |
| Presupuestos | Placeholder |
| SPP | Placeholder |

Invitar empresa (modal de búsqueda → `empresas-para-invitar` + `invitar`). Apartado Empresas: grupo de participantes y grupo «Invitaciones pendientes» (cancelar). Si la empresa activa tiene invitación pendiente, banner para contestar. Reinvitar desde filas `rechazado`.

Salir = volver al listado o menú (sin modo sticky global).

## Contratos

Listado, alta, edición y detalle viven **embebidos** en el detalle del proyecto (`/pages/proveedor/proyectos/:proyectoId` + query `nuevoContrato` / `editarContrato` / `contratoId`). Las rutas legacy `…/contratos/…` redirigen al hub.

Sin campo texto “nombre de proyecto” en el formulario del contrato: el contexto es la ruta / el shell del proyecto.

Detalle en [control-calidad/front.md](../control-calidad/front.md).
