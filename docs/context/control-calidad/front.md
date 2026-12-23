# Control de calidad — Front

Las pantallas viven en `app-proveedores` (`contrato-pieza-proveedor/`; UI embebida en el detalle de proyecto).

Entrada canónica: menú **Proyectos** → detalle del proyecto → apartado **Contratos**. La producción se opera en el apartado **Producción** del mismo proyecto.

Ruta canónica (hub): `/pages/proveedor/proyectos/:proyectoId`  
Query embebidas:

| Query | Vista |
|-------|--------|
| _(ninguna)_ + módulo Contratos | Listado |
| `?nuevoContrato=1` | Form alta |
| `?editarContrato=:id` | Form edición |
| `?contratoId=:id` | Detalle |
| `?produccion=1` | Apartado Producción |
| `?produccion=1&piezaId=:id` | Detalle de una pieza terminada |

Rutas legacy `/proyectos/:proyectoId/contratos/*` redirigen al hub con la query correspondiente.

Shell (`AppStateService`): `Proyectos: #id Nombre` + subtítulo del subdominio (`Contratos`, `Nuevo contrato`, `Editar contrato`, folio del detalle, etc.).

Sub-header en escritorio: breadcrumb clicable `Proyectos › #id Nombre › Contratos › …` (último tramo = ubicación actual). En el teléfono el subheader muestra solo las acciones y el tutorial. Menú Empresas/Contratos/Producción en lateral (desktop) o tabs abajo (móvil).

Deep-link de envío, respuesta y modificación del contrato: `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`. Al abrirlo se cambia a la empresa del aviso.

Deep-link pieza terminada: `/pages/proveedor/proyectos/{proyectoId}?produccion=1&piezaId={piezaId}`. El aviso llega al cliente cuando el fabricante registra la pieza.

Ver también [proyectos/front.md](../proyectos/front.md). Implementación UI: chat/front aparte.

## Listado

Embebido en el panel del proyecto (junto a «En este proyecto»). Búsqueda y conteo. Botón **Nuevo contrato**. Un solo listado: une generados y recibidos del proyecto (sin filtro de segmento en UI).

Cada tarjeta: folio `CTR-###`, nombre y estado. Si la empresa en sesión es Genera o Cliente del contrato, la tarjeta muestra **Editar** (`?editarContrato=:id`) en cualquier estado. El vacío ofrece crear el primero **en este proyecto**.

Filtro de estados (pills): **Todos**, **Enviado**, **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera Contrato, Estado y Acciones. Móvil: cards. `borrador` sale en Todos, sin filtro propio.

La búsqueda va en la barra del listado. El botón ℹ️ del subheader del proyecto (hub) abre el tour `contratos-pieza-listado` cuando la vista embebida es el listado.

## Tutoriales

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, **un paso por elemento / acción**; se omiten si no están visibles.

| Clave | Alcance |
|-------|---------|
| `contratos-pieza-listado` | búsqueda, filtros, estados, card, Editar (si aplica), + nuevo |
| `contratos-pieza-formulario` | contexto, datos, conceptos, anexos, términos, Cancelar / Borrador / Enviar |
| `contratos-pieza-detalle` | datos, tabs, empresas, términos, planos, fotos, concepto + Editar / Enviar / Eliminar (cada botón un paso) |

| Pieza | Ruta |
|-------|------|
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

## Formulario

**Una sola pantalla**, embebida en el detalle del proyecto (panel de contenido junto a «En este proyecto»). No sale del contexto: menú lateral/tabs del proyecto se mantienen. Contraparte desde empresas aceptadas del proyecto (sin paso de empresa).

El encabezado embebido declara **Contrato de fabricación de piezas**. Secciones en el mismo scroll (layout **vertical**): **Contexto** (fichas Fabricante/Cliente) → **Datos** (nombre, folio auto, plazo, descripción y ubicación de la obra, con el mapa para marcar el punto) → **Conceptos** → **Anexos globales** → **Términos y condiciones**. En móvil cada sección queda en su bloque, los controles se apilan en vertical y las fichas Fabricante/Cliente inician colapsadas. Las cards del formulario llevan sombra para separarse del fondo blanco; al abrirlas se ven representante, contactos y la edición. En edición esas fichas conservan las empresas del contrato, también cuando lo abre el Cliente. Cada ficha muestra el rol, la empresa y el representante cuando existe. El distintivo de la ficha usa el logo de la empresa; si no hay logo, muestra las iniciales. No usa la foto de perfil del usuario. El logo va a la izquierda del nombre y del representante, con esquinas redondeadas, y el texto se desplaza a su derecha. Debajo quedan el correo, teléfono, dirección y RFC, sin repetir esas etiquetas. Alta/edición de concepto: **modal centrado** con nombre, clave, cantidad, unidad, especificaciones de fabricación, especificaciones de control de calidad y planos del concepto. La cantidad es un número: no se genera una fila por unidad. En escritorio la tabla de conceptos muestra un resumen de fabricación y de control de calidad. En móvil, cada card de concepto agregado muestra el nombre, la clave, la cantidad con su unidad, los planos y esos resúmenes, sin repetir esas etiquetas, y abre ese detalle al tocarla; la cantidad no se edita desde la card. El botón para quitar el concepto está en la esquina superior y pide confirmación. Acciones en subheader del hub: **Cancelar** / **Borrador** / **Enviar**. Cada concepto necesita **al menos un plano**. Las fotos siguen opcionales en Anexos. La ayuda de la sección se abre con el icono de información. El selector ocupa el ancho de la sección, con borde punteado gris claro, esquinas redondeadas, que pasa a azul al pasar el cursor, al pulsar o al recibir foco. El selector de fotos acumula archivos en cada selección y la vista previa se va sumando. Cada anexo muestra su título y, si existe, la descripción. Desde la vista previa se puede quitar el archivo o editar el título y la descripción en un modal. El modal usa los controles compactos de Proyectos, con contador de caracteres, y muestra la vista previa de la imagen o del PDF cuando el archivo lo permite. Los modales de edición del contrato aparecen al centro y sin la rayita superior. Las confirmaciones y los avisos usan los modales estándar de la app. Debajo del selector se muestran las vistas previas de los planos y fotos ya cargados y de las fotos recién elegidas. El selector de planos del concepto usa el mismo borde. Términos y condiciones: bloque con interruptor **Incluir términos** y botón **Configurar términos**; cláusulas del contrato (entrega, inicio al autorizar, planos, cambios, alcance, garantía y observaciones). Se guardan en el contrato y se ven en la pestaña **Términos** del detalle.

Campos: **nombre**, **folio** (`CTR-###`, consecutivo por proyecto; preview `next-folio`), descripción, plazo y **ubicación del contrato**. El nombre, la descripción, el nombre del concepto, el título del anexo y las observaciones se capitalizan mientras se escriben. La clave, la unidad, el folio, el correo y el RFC no se capitalizan. En el formulario la ubicación se marca en el mapa, con altura visible de 320 px, o se escribe; la rueda y un dedo desplazan la página, y en el teléfono el mapa se mueve con dos dedos. Esa ubicación se guarda en el contrato y no cambia la del proyecto. El detalle la muestra en solo lectura, con el mapa a 140 px de alto. El mapa es Leaflet con teselas de OpenStreetMap. El UUID se genera y se guarda; no se muestra en la interfaz. Tipos: nombre, clave, cantidad + unidad, especificaciones opcionales y planos del concepto. Al elegir un plano o una foto se abre el modal de título y descripción. El plazo de entrega es una sola fecha; si los términos incluyen entrega, la cláusula usa esa misma fecha.

CTA **Nuevo contrato** abre el form embebido (`?nuevoContrato=1`). Editar (tarjeta del listado o icono del subheader del detalle) abre `?editarContrato=:id` para Genera o Cliente, en cualquier estado. El icono de editar del detalle está siempre en el subheader, a la izquierda del tutorial. Cancelar/guardar vuelve al listado o al detalle del mismo proyecto.

## Detalle

Embebido en el mismo panel del proyecto (`?contratoId=:id`).

**Subheader del proyecto:** en escritorio, sin back y con breadcrumb clicable (`Proyectos › #id Nombre › Contratos › Detalle`). En el teléfono solo quedan los botones de acción. **Editar** aparece siempre en el slot de acciones del subheader al abrir el detalle, sin importar el estado. **Enviar** solo si Genera y el contrato está en `borrador` o `requiere_cambios`. **Eliminar** solo si Genera y el contrato está en `borrador`.

**Card de datos (compacta):** tipo **Contrato de fabricación de piezas**; folio `CTR-###` + nombre; fecha de inicio del proyecto a la derecha; debajo, descripción, ubicación de la obra con su mapa y plazo de entrega. El estado sigue en el subtítulo del shell.

**Card panel:** tabs **Resumen** (fichas Fabricante/Cliente) / **Conceptos** / **Términos** / **Anexos** / **Historial**. Historial queda al final. En Conceptos y Anexos se muestra quién autorizó o rechazó y la fecha. Historial lista las acciones con usuario y empresa, y permite abrir una versión anterior en solo lectura. El detalle se sigue leyendo con esas pestañas y la cabecera del acuerdo. En Resumen, **Fabricante** y **Cliente** se muestran en fichas compactas: rol, nombre de la empresa y representante si existe. El logo va debajo del nombre y del representante, a la izquierda, con esquinas redondeadas. Debajo quedan el correo, teléfono, dirección y RFC, sin repetir esas etiquetas. Correo, teléfono y RFC van en dos columnas cuando la ficha es ancha; la dirección ocupa el ancho completo. Las gráficas de avance por concepto y por cantidad ya no están en Resumen. En Conceptos cada concepto es una tarjeta compacta: nombre, estado, clave, cantidad con su unidad, especificaciones de fabricación, control de calidad y planos. Si falta una especificación, se indica. No hay barra de avance de producción. No hay lista de piezas ni pedido de plano por unidad. Cliente en `enviado`: autoriza/rechaza planos y conceptos. **Términos** muestra las cláusulas activas; si no hay, indica que no hay términos.

Deep-link y rutas legacy `…/contratos/detalle/:id` abren el hub con `?contratoId=:id`.

Suscripciones con `takeUntil(destroy$)`. Carga del listado, formulario y detalle con skeleton de la misma composición, sin spinner de página. Guardar, enviar, eliminar, autorizar, rechazar y quitar archivos o conceptos piden confirmación; tras confirmar se muestra loading de la acción. Las confirmaciones usan el modal estándar de la app. El rechazo de un concepto o de un plano pide el motivo en ese mismo modal. Los avisos de éxito, error o validación usan el modal de información, con el botón Aceptar.

## Producción

Apartado del proyecto, separado del detalle del contrato. Identificador interno: `qc`. En el menú del proyecto, **Producción** y **Control de calidad** ocupan el menú lateral en escritorio y el pie en el teléfono.

Arriba, una tarjeta por contrato visible, con el mismo patrón de Empresas: título de grupo, ficha con borde superior de color, icono, estado, folio, nombre, cantidades y barra de avance. La cuadrícula es la misma que la de empresas. El avance se documenta aunque el contrato todavía no esté autorizado. Control de calidad muestra el vacío de evaluaciones; el flujo de revisión queda para después.

El subheader tiene **+** para registrar pieza cuando la sección es Producción y el formulario está cerrado. Con el formulario abierto, el subheader muestra cancelar y registrar, como en las demás pantallas del proyecto. El formulario vive en el mismo panel blanco de Configuración, con sus campos compactos: etiqueta tenue, icono y control. Pide un contrato visible que todavía tenga piezas pendientes, foto y ubicación del dispositivo. La foto admite JPG, PNG o WEBP hasta 10 MB. No se puede registrar más piezas que las solicitadas en el contrato. Registrar pide confirmación y luego loading de la acción.

La lista de producción muestra cada pieza como ficha de empresa: foto, folio, contrato, fecha y quien la registró. Al abrirla se usa la cabecera y el panel de Configuración, con la foto y esos datos. Carga del tablero con skeleton. Tour: `proyectos-calidad`.

Servicio: `produccion.service.ts`. Modelos: `produccion.model.ts`.
