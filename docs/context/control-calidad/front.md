# Control de calidad — Front

Las pantallas viven en `app-proveedores` (`contrato-pieza-proveedor/`; UI embebida en el detalle de proyecto).

Entrada canónica: menú **Proyectos** → detalle del proyecto → apartado **Contratos**.

Ruta canónica (hub): `/pages/proveedor/proyectos/:proyectoId`  
Query embebidas:

| Query | Vista |
|-------|--------|
| _(ninguna)_ + módulo Contratos | Listado |
| `?nuevoContrato=1` | Form alta |
| `?editarContrato=:id` | Form edición |
| `?contratoId=:id` | Detalle |

Rutas legacy `/proyectos/:proyectoId/contratos/*` redirigen al hub con la query correspondiente.

Shell (`AppStateService`): `Proyectos: #id Nombre` + subtítulo del subdominio (`Contratos`, `Nuevo contrato`, `Editar contrato`, folio del detalle, etc.).

Sub-header: breadcrumb clicable `Proyectos › #id Nombre › Contratos › …` (último tramo = ubicación actual). Menú Empresas/Contratos/Calidad en lateral (desktop) o tabs abajo (móvil).

Deep-link notificación envío: `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`.

Ver también [proyectos/front.md](../proyectos/front.md). Implementación UI: chat/front aparte.

## Listado

Embebido en el panel del proyecto (junto a «En este proyecto»). Búsqueda y conteo. Botón **Nuevo contrato**. Un solo listado: une generados y recibidos del proyecto (sin filtro de segmento en UI).

Cada tarjeta: folio `CTR-###` / nombre, detalle (conceptos y cantidad), plazo, estado y barra de avance. Si la empresa en sesión es Genera o Cliente del contrato, la tarjeta muestra **Editar** (`?editarContrato=:id`) en cualquier estado. El vacío ofrece crear el primero **en este proyecto**.

Filtro de estados (pills): **Todos**, **Enviado**, **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera. Móvil: cards. `borrador` sale en Todos, sin filtro propio.

La búsqueda va en la barra del listado. El botón ℹ️ del subheader del proyecto (hub) abre el tour `contratos-pieza-listado` cuando la vista embebida es el listado.

## Tutoriales

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, **un paso por elemento / acción**; se omiten si no están visibles.

| Clave | Alcance |
|-------|---------|
| `contratos-pieza-listado` | búsqueda, filtros, estados, card, Editar (si aplica), avance, + nuevo |
| `contratos-pieza-formulario` | contexto, datos, conceptos, anexos, términos, Cancelar / Borrador / Enviar |
| `contratos-pieza-detalle` | datos, tabs, empresas, términos, planos, fotos, concepto + Editar / Enviar / Eliminar (cada botón un paso) |

| Pieza | Ruta |
|-------|------|
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

## Formulario

**Una sola pantalla**, embebida en el detalle del proyecto (panel de contenido junto a «En este proyecto»). No sale del contexto: menú lateral/tabs del proyecto se mantienen. Contraparte desde empresas aceptadas del proyecto (sin paso de empresa).

El encabezado embebido declara **Contrato de fabricación de piezas**. Secciones en el mismo scroll (layout **vertical**): **Contexto** (fichas Genera/Cliente) → **Datos** (nombre, folio auto, plazo, descripción) → **Conceptos** → **Anexos globales** → **Términos y condiciones**. En cada ficha el dato principal es el representante y el cargo; debajo, **Representa a** la empresa, y luego correo, teléfono, dirección y RFC. Alta/edición de concepto: **modal sheet** con nombre, clave, cantidad, unidad, especificaciones de fabricación, especificaciones de control de calidad y planos del concepto. La cantidad es un número: no se genera una fila por unidad. En escritorio la tabla de conceptos muestra un resumen de fabricación y de control de calidad. En móvil, cada card de concepto agregado muestra cantidad, unidad, planos y esos resúmenes, y abre ese detalle al tocarla; la cantidad no se edita desde la card. El botón para quitar el concepto está en la esquina superior y pide confirmación. Acciones en subheader del hub: **Cancelar** / **Borrador** / **Enviar**. Cada concepto necesita **al menos un plano**. Las fotos siguen opcionales en Anexos. Términos y condiciones: interruptor + **Configurar términos** (mismo patrón que presupuestos); cláusulas del contrato (entrega, inicio al autorizar, planos, cambios, alcance, garantía y observaciones). Se guardan en el contrato y se ven en la pestaña **Términos** del detalle.

Campos: **nombre** (se conserva el texto que escribe el usuario), **folio** (`CTR-###`, consecutivo por proyecto; preview `next-folio`), descripción, plazo. El UUID se genera y se guarda; no se muestra en la interfaz. Tipos: nombre, clave (capitalizada), cantidad + unidad, especificaciones y planos del concepto.

CTA **Nuevo contrato** abre el form embebido (`?nuevoContrato=1`). Editar (tarjeta del listado o icono del subheader del detalle) abre `?editarContrato=:id` para Genera o Cliente, en cualquier estado. El icono de editar del detalle está siempre en el subheader, a la izquierda del tutorial. Cancelar/guardar vuelve al listado o al detalle del mismo proyecto.

## Detalle

Embebido en el mismo panel del proyecto (`?contratoId=:id`).

**Subheader del proyecto:** sin back button; breadcrumb clicable (`Proyectos › #id Nombre › Contratos › Detalle`). **Editar** aparece siempre en el slot de acciones del subheader al abrir el detalle, sin importar el estado. **Enviar** solo si Genera y el contrato está en `borrador` o `requiere_cambios`. **Eliminar** solo si Genera y el contrato está en `borrador`.

**Card de datos (compacta):** folio `CTR-###` + nombre; plazo y descripción. Anillos pequeños (conceptos / cantidad / % avance) a la derecha en desktop y debajo en móvil. Sin badge de estado (el estado vive en el subtítulo del shell).

**Card panel:** tabs **Resumen** (fichas Genera/Cliente) / **Conceptos** / **Términos** / **Anexos**. Anexos queda al final. El detalle se sigue leyendo con esas pestañas, la cabecera compacta y los anillos. En Resumen, cada ficha muestra el rol, el representante, el cargo y **Representa a** la empresa; debajo, correo, teléfono, dirección y RFC. Las gráficas de avance por concepto y por cantidad ya no están en Resumen; el avance sigue en los anillos de la cabecera. En Conceptos se ven cantidad, especificaciones de fabricación, control de calidad y planos del concepto; si falta una especificación, se indica. No hay lista de piezas ni pedido de plano por unidad. Cliente en `enviado`: autoriza/rechaza planos y conceptos. **Términos** muestra las cláusulas activas; si no hay, indica que no hay términos.

Deep-link y rutas legacy `…/contratos/detalle/:id` abren el hub con `?contratoId=:id`.

Suscripciones con `takeUntil(destroy$)`. Carga del listado, formulario y detalle con skeleton de la misma composición, sin spinner de página. Guardar, enviar, eliminar, autorizar, rechazar y quitar archivos o conceptos piden confirmación; tras confirmar se muestra loading de la acción. Los avisos de éxito, error o validación se muestran en un modal de información.
