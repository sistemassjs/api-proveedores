# Control de calidad — Flujos

## Generar

1. Desde un **proyecto** (participación `aceptado`), la empresa activa elige otra empresa cliente.
2. Indica plazo opcional y uno o más conceptos (API: `tipos`; el proyecto ya viene de la ruta).
3. Cada concepto trae nombre, clave, cantidad a fabricar y unidad. Material queda visible. Desde especificaciones, el resto va en **Avanzado**: especificaciones, acabado, otras características, control de calidad, planos y anexos. Nada de eso es obligatorio.
4. Opcional: fotos de referencia y términos y condiciones. Las cláusulas de este contrato de fabricación se configuran en un modal y cada una se puede marcar o quitar. Entrega pide la fecha del plazo y garantía pide los días.
5. En la ficha de su propia empresa, **Editar** abre un modal con los datos de esa empresa. El modal es de edición: el encabezado muestra el logo y el nombre de la empresa, y las pestañas de carpeta quedan bajo el encabezado, en este orden: **Representante**, **Datos fiscales** y **Cuentas bancarias**. Representante va primero. Los datos fiscales se pueden capturar y se puede subir el documento junto con ellos; no se validan. Del perfil se elige una sola cuenta, en una tarjeta compacta con el logo original del banco, o se capturan banco, titular, CLABE y cuenta sin validarlos. Si al guardar faltan datos, el aviso queda dentro del modal, bajo el control correspondiente, con borde rojo y un brinco. Solo ve y captura los datos de la empresa de la ruta. La otra empresa ve el snapshot cuando la dueña lo incluyó. El folio interno de cada empresa es opcional y no cambia el folio `CTR-###`.
6. El contrato queda en `borrador` con `proyecto_id` obligatorio. No se generan piezas ni series por unidad.

## Editar y borrar

Genera o Cliente pueden editar el contrato en cualquier estado en que lo vean. Antes de cambiar un contrato que todavía no tiene versiones, se guarda el estado previo. Después de cada alta, edición, envío, archivo o decisión se guarda una versión nueva. Editar actualiza los conceptos y conserva los planos y anexos de los conceptos que siguen en el contrato. Si el contrato ya no es borrador, el cambio lo pasa a `requiere_cambios` y las autorizaciones vigentes vuelven a pendiente; la versión anterior, con esas autorizaciones, sigue consultable. Si se quita un concepto, se quitan sus planos y anexos. Los planos generales anteriores y las fotos del contrato se conservan. Cada acción queda en el historial con el usuario y la empresa.

Si el contrato ya no está en `borrador`, al guardar cambios, cargar, quitar o actualizar un archivo se avisa a gerente y supervisor de la otra empresa, salvo quien editó. El aviso abre `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`. Un borrador no avisa al cliente, porque todavía no lo ve.

Solo se borra en `borrador`, y solo si el contrato no tiene piezas terminadas registradas. Se eliminan los archivos del disco y el registro.

## Enviar

Hace falta al menos un concepto. Los planos y los anexos de cada concepto son opcionales, y se puede quitar cualquier plano.

Al enviar:

- las autorizaciones de conceptos (API `tipos`) y de planos vuelven a `pendiente`;
- el estado pasa a `enviado`;
- se avisa al gerente y al supervisor activos de la empresa cliente, en la app Gestión Plus (`forClientApps('gestion')`). El rol se toma de la membresía y, si falta, del rol de la cuenta. El aviso lleva `proveedor_id` del cliente y abre `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`. El push sale aunque falle el aviso en tiempo real, con el mismo formato FCM de presupuestos: `title` y `body`.

La empresa cliente no ve borradores.

## Autorizar

Con el contrato en `enviado`, la empresa cliente puede aceptar o rechazar el contrato completo. Aceptar autoriza los conceptos y planos que siguen pendientes y guarda una versión con la acción `contrato_aceptar`. Esa versión es el sello de acuerdo: deja constancia de quién aceptó, de qué empresa y en qué momento. Si el cliente cierra la revisión autorizando el último concepto o plano pendiente, también se guarda ese sello. Rechazar pide una nota y rechaza esos pendientes. También puede autorizar o rechazar cada plano y cada concepto. El rechazo lleva motivo. El detalle y cada versión se pueden descargar en PDF A4, con márgenes de 25 mm y el mismo formato de documento que el presupuesto: encabezado con logo y folio, fichas de las empresas, tabla de conceptos, encargado, datos fiscales o cuentas que cada empresa decidió incluir, términos y pie. El PDF de un sello imprime esa constancia. Si la empresa cliente todavía no completó el encargado, los datos fiscales o las cuentas, el detalle se lo pide en la ficha de su empresa antes de aceptar. Esa respuesta no reabre las autorizaciones.

- Si algo queda rechazado, el contrato pasa a `requiere_cambios`.
- Si todos los conceptos quedan autorizados y no hay planos pendientes o rechazados, pasa a `autorizado`.
- Si todavía hay pendientes y no hay rechazos, sigue en `enviado`.

Las fotos y los anexos del concepto no entran en esa decisión. Los planos del concepto sí.

Cuando la decisión cierra el contrato en `autorizado` o en `requiere_cambios`, se avisa a gerente y supervisor de la empresa que lo generó. Mientras queden pendientes y no haya rechazos, el contrato sigue en `enviado` y no se envía ese aviso. El enlace abre el detalle del contrato.

Desde `requiere_cambios` la empresa que generó el contrato corrige y vuelve a enviar. El envío limpia las autorizaciones anteriores.

## Completado

El valor `completado` existe en el dominio (filtro y `segment_counts`) para cuando el contrato cierre tras el control de fabricación. En esta entrega **ningún flujo lo asigna todavía**: la lógica de `borrador`, `enviado`, `autorizado` y `requiere_cambios` se mantiene.

## Pieza terminada

1. En el proyecto, apartado Producción, gerente o supervisor de una empresa participante registra la pieza.
2. Indica un contrato visible de ese proyecto en el que su empresa sea Genera o Cliente, sube la foto y toma la ubicación. El contrato puede estar en `borrador`, `enviado`, `requiere_cambios`, `autorizado` o `completado`. La empresa cliente no ve ni registra piezas de un `borrador`.
3. El registro no crea piezas de antemano y no pide concepto. Se rechaza el alta cuando las piezas terminadas del contrato ya igualan la cantidad solicitada, que es la suma de las cantidades de sus conceptos.
4. Si registra el fabricante y el cliente ya ve el contrato, se avisa a gerente y supervisor de la empresa cliente, salvo quien registró. El aviso va del fabricante al cliente que contrata. En un `borrador` no se avisa, porque el cliente todavía no ve el contrato. El aviso abre `/pages/proveedor/proyectos/{proyectoId}?produccion=1&piezaId={piezaId}`. Tipo: `pieza-terminada`.
5. El tablero suma esas piezas como terminadas del contrato, aunque todavía no esté autorizado. Control de calidad queda como sección del mismo apartado; las evaluaciones aún no se registran.
