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

El encabezado embebido declara **Contrato de fabricación de piezas**. Secciones en el mismo scroll (layout **vertical**): **Contexto** (fichas Fabricante/Cliente) → **Datos** (nombre, folio auto, plazo, descripción y ubicación de la obra, con el mapa para marcar el punto) → **Conceptos** → **Anexos globales** → **Términos y condiciones**. En móvil cada sección queda en su bloque, los controles se apilan en vertical y las fichas Fabricante/Cliente inician colapsadas. Las cards del formulario llevan sombra para separarse del fondo blanco; al abrirlas se ven el encargado y los contactos. La ficha de la empresa de la ruta tiene **Editar**. En edición esas fichas conservan las empresas del contrato, también cuando lo abre el Cliente. Cada ficha muestra el rol, la empresa y el encargado cuando se incluyó. El distintivo de la ficha usa el logo de la empresa; si no hay logo, muestra las iniciales. No usa la foto de perfil del usuario. El logo va a la izquierda del nombre y del encargado, con esquinas redondeadas, y el texto se desplaza a su derecha. Debajo quedan el correo, teléfono y dirección. El RFC solo se muestra en la ficha de la empresa de la ruta. Alta/edición de concepto: **modal centrado** con nombre, clave, cantidad, unidad y material. Desde especificaciones, el resto queda bajo una línea tenue con el texto **Avanzado**, que oculta y muestra especificaciones, acabado, otras características, control de calidad, planos y anexos. Ninguno de esos datos es obligatorio. El bloque abre solo si el concepto ya tiene alguno de esos datos, o si una característica adicional quedó incompleta. La cantidad es un número: no se genera una fila por unidad. En escritorio la tabla de conceptos muestra un resumen de las características de fabricación y de control de calidad. En móvil, cada card de concepto agregado muestra el nombre, la clave, la cantidad con su unidad, los planos y el resumen de las características de fabricación y de control de calidad, y abre ese detalle al tocarla; la cantidad no se edita desde la card. El botón para quitar el concepto está en la esquina superior y pide confirmación. Acciones en subheader del hub: **Cancelar** / **Borrador** / **Enviar**. Los planos y los anexos de cada concepto son opcionales. Las fotos siguen opcionales en Anexos. La ayuda de la sección se abre con el icono de información. El selector ocupa el ancho de la sección, con borde punteado gris claro, esquinas redondeadas, que pasa a azul al pasar el cursor, al pulsar o al recibir foco. El selector de fotos acumula archivos en cada selección y la vista previa se va sumando. Cada anexo muestra su título y, si existe, la descripción. Desde la vista previa se puede quitar el archivo o editar el título y la descripción en un modal. El modal usa los controles compactos de Proyectos, con contador de caracteres, y muestra la vista previa de la imagen o del PDF cuando el archivo lo permite. Los modales de edición del contrato aparecen al centro y sin la rayita superior. Las confirmaciones y los avisos usan los modales estándar de la app. Debajo del selector se muestran las vistas previas de los planos y fotos ya cargados y de las fotos recién elegidas. El selector de planos del concepto usa el mismo borde. Términos y condiciones: interruptor **Incluir términos**. Al activarlo se abre el modal con la misma hoja que el de términos de presupuesto: cabecera con cierre, filas para marcar cada cláusula, observaciones adicionales y pie con **Cancelar** y **Guardar**. Las cláusulas son las de este contrato de fabricación: entrega, inicio al autorizar, planos, especificaciones, cambios, alcance, cantidad, registro de pieza terminada, garantía y observaciones. Cada cláusula se marca o se quita. Si marcas entrega, el modal deja elegir la fecha del plazo del contrato. Si marcas garantía, eliges los días. Las observaciones se escriben en el mismo modal. Al guardar, el formulario muestra las condiciones elegidas. Se ven en la pestaña **Términos** del detalle. En la ficha de la empresa de la ruta, **Editar** abre un modal de edición. El encabezado del modal muestra el logo y el nombre de la empresa. Las pestañas de carpeta quedan bajo el encabezado, en este orden: **Representante**, **Datos fiscales** y **Cuentas bancarias**. Representante va primero y cada pestaña muestra sus campos de captura. El representante se edita una sola vez y los datos editables usan campos de captura compactos. Los datos fiscales se muestran en controles de solo lectura, con el aviso de que no se pueden editar aquí, y si la empresa tiene constancia fiscal se puede descargar. Cada cuenta registrada del perfil es una tarjeta con el logo original del banco, el alias, el titular, la CLABE y el número de cuenta. Se pueden marcar las que entran al contrato. Si el perfil no tiene cuentas, el modal lo indica. Si al guardar faltan datos, el aviso queda dentro del modal, bajo el control correspondiente, con borde rojo y un brinco. El guardado del contrato pide completar ese modal. La otra ficha no ofrece esa edición. Solo se cargan los datos de la empresa de la ruta. El encargado se puede ingresar; los datos fiscales y las cuentas se leen del perfil.

Campos: **nombre**, **folio** (`CTR-###`, consecutivo por proyecto; preview `next-folio`), descripción, plazo y **ubicación del contrato**. El nombre, la descripción, el nombre del concepto, el título del anexo y las observaciones se capitalizan mientras se escriben. La clave, la unidad, el folio, el correo y el RFC no se capitalizan. En el formulario la ubicación se marca en el mapa, con altura visible de 320 px, o se escribe; la rueda y un dedo desplazan la página, y en el teléfono el mapa se mueve con dos dedos. Esa ubicación se guarda en el contrato y no cambia la del proyecto. El detalle la muestra en solo lectura, con el mapa a 140 px de alto. El mapa es Leaflet con teselas de OpenStreetMap. El UUID se genera y se guarda; no se muestra en la interfaz. Tipos: nombre, clave, cantidad + unidad y material. Especificaciones, acabado, otras características, control de calidad, planos y anexos del concepto son opcionales y van en **Avanzado**. Al elegir un plano, un anexo o una foto se abre el modal de título y descripción. El plazo de entrega es una sola fecha. Si los términos incluyen entrega, el modal de términos deja elegir esa misma fecha y la cláusula la usa.

CTA **Nuevo contrato** abre el form embebido (`?nuevoContrato=1`). Editar (tarjeta del listado o icono del subheader del detalle) abre `?editarContrato=:id` para Genera o Cliente, en cualquier estado. El icono de editar del detalle está siempre en el subheader, a la izquierda del tutorial. Cancelar/guardar vuelve al listado o al detalle del mismo proyecto.

## Detalle

Embebido en el mismo panel del proyecto (`?contratoId=:id`).

**Subheader del proyecto:** en escritorio, sin back y con breadcrumb clicable (`Proyectos › #id Nombre › Contratos › Detalle`). En el teléfono solo quedan los botones de acción. **Editar** aparece siempre en el slot de acciones del subheader al abrir el detalle, sin importar el estado. **Descargar** baja el PDF A4 del contrato, con márgenes de 25 mm, encabezado, fichas de las empresas, conceptos, términos y pie. **Enviar** solo si Genera y el contrato está en `borrador` o `requiere_cambios`. **Eliminar** solo si Genera y el contrato está en `borrador`. **Aceptar** y **Rechazar** solo si Cliente y el contrato está en `enviado`.

**Aviso de decisión:** si el cliente abre un contrato `enviado`, el aviso **Este contrato espera tu decisión** queda al inicio del detalle, antes de la card de datos, con **Rechazar** y **Aceptar contrato**. Si el contrato está `autorizado`, al inicio aparece el **Sello de acuerdo** con la versión, la empresa, quien aceptó y la fecha, y el botón para descargar esa versión.

**Card de datos (compacta):** tipo **Contrato de fabricación de piezas**; folio `CTR-###` + nombre; fecha de inicio del proyecto a la derecha; debajo, descripción, ubicación de la obra con su mapa y plazo de entrega. El estado sigue en el subtítulo del shell.

**Card panel:** tabs **Resumen** (fichas Fabricante/Cliente) / **Conceptos** / **Términos** / **Anexos** / **Historial**. Historial queda al final. En Conceptos y Anexos se muestra quién autorizó o rechazó y la fecha. Historial lista las acciones con usuario y empresa, y permite abrir una versión anterior en solo lectura. La versión de aceptación se marca como **Sello de acuerdo** y se puede descargar. El detalle se sigue leyendo con esas pestañas y la cabecera del acuerdo. En Resumen, **Fabricante** y **Cliente** se muestran en fichas compactas: rol, nombre de la empresa y encargado si se incluyó. En móvil esas fichas inician colapsadas, como en el formulario. Al abrirlas, los datos quedan en pestañas de carpeta, como en el modal: **Representante**, **Datos fiscales** y **Cuentas bancarias**. Representante va primero. Cada dato se muestra con su etiqueta, icono y valor, sin controles de captura. Representante muestra el encargado y el contacto. Datos fiscales muestra RFC, razón social, régimen y domicilio cuando esa empresa los incluyó. Cuentas bancarias muestra las cuentas del contrato con el logo original del banco. El logo de la empresa va debajo del nombre, a la izquierda, con esquinas redondeadas. Las gráficas de avance por concepto y por cantidad ya no están en Resumen. En Conceptos cada concepto es una tarjeta compacta: nombre, estado, clave, cantidad con su unidad, características de fabricación, control de calidad, planos y anexos. Los planos se pueden quitar aunque sea el último. Los anexos no se autorizan. Si falta una característica o una especificación, se indica. No hay barra de avance de producción. No hay lista de piezas ni pedido de plano por unidad. Cliente en `enviado`: ve el aviso **Este contrato espera tu decisión**, con **Aceptar contrato** y **Rechazar**. Aceptar autoriza los conceptos y planos pendientes y guarda el sello de acuerdo. Rechazar abre un modal con las notas **Los planos no coinciden con lo solicitado**, **Faltan especificaciones o medidas** y **Otros**. Otros pide el texto. La misma nota se usa al rechazar un concepto o un plano. También puede autorizar o rechazar cada plano y cada concepto por separado. **Términos** muestra las cláusulas activas; si no hay, indica que no hay términos. Si la empresa de la ruta todavía no completó sus datos, el detalle lo pide en la ficha de esa empresa, en Resumen. **Editar** abre el mismo modal de edición: el encabezado muestra el logo y el nombre de la empresa, y las pestañas de carpeta quedan bajo el encabezado, en este orden: **Representante**, **Datos fiscales** y **Cuentas bancarias**. Representante va primero y cada pestaña muestra sus campos de captura. Los datos fiscales se muestran en controles de solo lectura, con el aviso de que no se pueden editar aquí, y si la empresa tiene constancia fiscal se puede descargar. Cada cuenta registrada del perfil es una tarjeta con el logo original del banco, el alias, el titular, la CLABE y el número de cuenta. Se pueden marcar las que entran al contrato. Si el perfil no tiene cuentas, el modal lo indica. Si al guardar faltan datos, el aviso queda dentro del modal, bajo el control correspondiente, con borde rojo y un brinco. Después de guardar, la ficha se puede volver a editar. En Resumen, el encargado, los datos fiscales y las cuentas que cada empresa decidió incluir se ven en la ficha de esa empresa. El RFC de la otra empresa solo aparece si esa empresa lo incluyó. El cliente no puede aceptar mientras esa elección siga pendiente.

Deep-link y rutas legacy `…/contratos/detalle/:id` abren el hub con `?contratoId=:id`.

Suscripciones con `takeUntil(destroy$)`. Carga del listado, formulario y detalle con skeleton de la misma composición, sin spinner de página. Guardar, enviar, eliminar, autorizar, rechazar y quitar archivos o conceptos piden confirmación; tras confirmar se muestra loading de la acción. Las confirmaciones usan el modal estándar de la app. El rechazo de un concepto o de un plano usa el modal de notas de rechazo. Los avisos de éxito, error o validación usan el modal de información, con el botón Aceptar. Las advertencias de datos del modal de la empresa aparecen bajo el control dentro de ese modal.

## Producción

Apartado del proyecto, separado del detalle del contrato. Identificador interno: `qc`. En el menú del proyecto, **Producción** y **Control de calidad** ocupan el menú lateral en escritorio y el pie en el teléfono.

Arriba, una tarjeta por contrato visible, con el mismo patrón de Empresas: título de grupo, ficha con borde superior de color, icono, estado, folio, nombre, cantidades y barra de avance. La cuadrícula es la misma que la de empresas. El avance se documenta aunque el contrato todavía no esté autorizado. Control de calidad muestra el vacío de evaluaciones; el flujo de revisión queda para después.

El subheader tiene **+** para registrar pieza cuando la sección es Producción y el formulario está cerrado. Con el formulario abierto, el subheader muestra cancelar y registrar, como en las demás pantallas del proyecto. El formulario vive en el mismo panel blanco de Configuración, con sus campos compactos: etiqueta tenue, icono y control. Pide un contrato visible que todavía tenga piezas pendientes, foto y ubicación del dispositivo. La foto admite JPG, PNG o WEBP hasta 10 MB. No se puede registrar más piezas que las solicitadas en el contrato. Registrar pide confirmación y luego loading de la acción.

La lista de producción muestra cada pieza como ficha de empresa: foto, folio, contrato, fecha y quien la registró. Al abrirla se usa la cabecera y el panel de Configuración, con la foto y esos datos. Carga del tablero con skeleton. Tour: `proyectos-calidad`.

Servicio: `produccion.service.ts`. Modelos: `produccion.model.ts`.
