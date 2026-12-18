# Control de calidad — Front

Las pantallas viven en `app-proveedores` (hoy `contrato-pieza-proveedor/`; reubicar bajo proyectos).

Entrada canónica: menú **Proyectos** → detalle del proyecto → apartado **Contratos**.

Ruta canónica: `/pages/proveedor/proyectos/:proyectoId/contratos/`  
(`crear`, `editar/:id`, `detalle/:id`).

Shell (`AppStateService`): `Proyectos: #id Nombre` + subtítulo del subdominio (`Contratos`, `Nuevo contrato`, etc.).

Sub-header: breadcrumb clicable `Proyectos › #id Nombre › Contratos › Contrato #n` (último tramo = ubicación actual). Menú Empresas/Contratos/Calidad en lateral (desktop) o tabs abajo (móvil).

Deep-link notificación envío: `/pages/proveedor/proyectos/{proyectoId}/contratos/detalle/{contratoId}`.

Ver también [proyectos/front.md](../proyectos/front.md). Implementación UI: chat/front aparte.

## Listado

Búsqueda y conteo. Botón **Nuevo contrato**. Generados/Recibidos siguen en la API; en la UI del listado no se muestran (el listado opera sobre generados).

Cada tarjeta: **Contrato #id**, detalle (tipos/piezas), plazo, estado y barra de avance. El vacío ofrece crear el primero **en este proyecto**. Back del listado → detalle del proyecto.

Filtro de estados (pills tipo NexProv): **Todos**, **En proceso** (`enviado`), **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera. Móvil: cards. El label largo de enviado en badge es «En proceso de autorización». `borrador` sigue en la lógica y sale en Todos, sin filtro propio. La búsqueda no se modifica.

La búsqueda va en la barra del listado. Botón de filtros avanzados: abre el mismo panel lateral que Presupuestos (overlay), con Desde/Hasta de plazo estimado (`ion-input type="date"`) y Aplicar/Limpiar. El botón ℹ️ del encabezado abre el tour `contratos-pieza-listado`.

## Tutorial del listado

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla.

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-listado` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre búsqueda, filtros avanzados, pestañas de estado, tarjeta, avance y el botón de nuevo contrato. No abre el panel ni el formulario.

## Formulario

**Una sola pantalla**, embebida en el detalle del proyecto (panel de contenido junto a «En este proyecto»). No sale del contexto: hero + menú lateral/tabs del proyecto se mantienen. Contraparte desde empresas aceptadas del proyecto (sin paso de empresa).

Secciones en el mismo scroll (layout **vertical**): **Contexto** (fichas Genera/Cliente con logo, contacto e edición del representante de la empresa que genera) → **Datos** (nombre, folio auto, UUID, plazo, descripción) → **Tipos de pieza** → **Anexos globales** → **Resumen** compacto. Pie fijo: **Cancelar** / **Guardar borrador** / **Enviar** (≥1 plano). Alta/edición de tipo: **modal sheet** (estilo invitación) con `app-matriz-unidad-select` (mismo select con buscador de PPTOs); cantidad con +/- y unidad en la misma fila.

**Anexos:** solo a nivel contrato. **Planos** (autorizables por el cliente; obligatorios para enviar) y **Fotos** (referencia; no se autorizan). No hay anexos “por tipo” en el alta (antes confundían porque la API los guardaba como globales).

Campos de contrato: **nombre** (identificador), **folio** (`CTR-###`, consecutivo por proyecto; preview con `next-folio`), descripción, UUID auto, plazo con atajos. Tipos: nombre, clave (capitalizada), cantidad + unidad. Escritorio: tabla; móvil: cards. Total = `cantidad`. Vista previa vía `POST .../vista-previa`. En edición (`editar/:id`) se regeneran piezas.

`empresa_genera` / `empresa_cliente` incluyen contacto: `contacto_nombre`, `contacto_cargo`, `contacto_telefono`, `contacto_correo`.

CTA **Nuevo contrato** (detalle o listado) abre el form embebido (`?nuevoContrato=1`). Cancelar/guardar vuelve al apartado Contratos del mismo proyecto.

## Detalle

Pantalla de detalle (Gestión `#006eff`) con scroll de página: **dos cards** separadas.

**Card cabecera:** izquierda `Contrato #N` + plazo; derecha tres anillos (**tipos de pieza**, **piezas a fabricar**, % avance). Subtítulo shell = nombre del proyecto.

**Card panel:** tabs estilo Chrome (sin franja gris vacía) + contenido. Activa fundida con el cuerpo; inactivas con fondo propio. Badge de conteo en Anexos/Piezas.

**Acciones:** Editar / Enviar / Eliminar en el `app-sub-header` (iconos).

**Resumen:**
- Arriba: **fichas de empresa** (Genera y Cliente) con logo (o iniciales), razón social y contactos con icono (correo, teléfono, dirección, RFC).
- Abajo: avance por tipo (barras) + donut de avance total.

Móvil: apilado. ≥640: fichas en 2 columnas; barras + donut en fila. ≥1024: márgenes laterales 144px.

`empresa_genera` / `empresa_cliente` en el resource incluyen `logo`, `rfc`, `email`, `telefono`, `direccion_empresa` y datos de representante (`contacto_*`).

Anexos/Piezas: listados con scroll interno. Acciones de edición en el subheader si el generador puede editar. Cliente en `enviado`: autoriza/rechaza planos y tipos.

El botón ℹ️ del encabezado abre el tour `contratos-pieza-detalle`.

## Tutorial del detalle

Mismo mecanismo que el listado: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla (p. ej. acciones solo si se puede editar; avance por tipo solo si hay datos).

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-detalle` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre cabecera, badges, pestañas, datos, empresas, avance general, avance por tipo y acciones de edición (sobre la pestaña Resumen).

Suscripciones con `takeUntil(destroy$)`. Carga del listado y del detalle con skeleton, sin spinner de página.
