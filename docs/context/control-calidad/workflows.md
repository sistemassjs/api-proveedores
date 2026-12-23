# Control de calidad — Flujos

## Generar

1. Desde un **proyecto** (participación `aceptado`), la empresa activa elige otra empresa cliente.
2. Indica plazo opcional y uno o más conceptos (API: `tipos`; el proyecto ya viene de la ruta).
3. Cada concepto trae nombre, clave, cantidad a fabricar, unidad, planos y especificaciones de fabricación y de control de calidad.
4. Cada concepto lleva al menos un plano. Opcional: fotos de referencia y términos y condiciones.
5. El contrato queda en `borrador` con `proyecto_id` obligatorio. No se generan piezas ni series por unidad.

## Editar y borrar

Genera o Cliente pueden editar el contrato en cualquier estado en que lo vean. Antes de cambiar un contrato que todavía no tiene versiones, se guarda el estado previo. Después de cada alta, edición, envío, archivo o decisión se guarda una versión nueva. Editar actualiza los conceptos y conserva los planos de los conceptos que siguen en el contrato. Si el contrato ya no es borrador, el cambio lo pasa a `requiere_cambios` y las autorizaciones vigentes vuelven a pendiente; la versión anterior, con esas autorizaciones, sigue consultable. Si se quita un concepto, se quitan sus planos. Los planos generales anteriores y las fotos del contrato se conservan. Cada acción queda en el historial con el usuario y la empresa.

Si el contrato ya no está en `borrador`, al guardar cambios, cargar, quitar o actualizar un archivo se avisa a gerente y supervisor de la otra empresa, salvo quien editó. El aviso abre `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`. Un borrador no avisa al cliente, porque todavía no lo ve.

Solo se borra en `borrador`, y solo si el contrato no tiene piezas terminadas registradas. Se eliminan los archivos del disco y el registro.

## Enviar

Hace falta al menos un concepto. Cada concepto necesita al menos un plano. Un contrato anterior que todavía tiene planos generales puede enviarse con esos planos.

No se puede quitar el último plano del contrato.

Al enviar:

- las autorizaciones de conceptos (API `tipos`) y de planos vuelven a `pendiente`;
- el estado pasa a `enviado`;
- se avisa al gerente y al supervisor activos de la empresa cliente, en la app Gestión Plus (`forClientApps('gestion')`). El rol se toma de la membresía y, si falta, del rol de la cuenta. El aviso lleva `proveedor_id` del cliente y abre `/pages/proveedor/proyectos/{proyectoId}?contratoId={contratoId}`. El push sale aunque falle el aviso en tiempo real, con el mismo formato FCM de presupuestos: `title` y `body`.

La empresa cliente no ve borradores.

## Autorizar

Con el contrato en `enviado`, la empresa cliente autoriza o rechaza cada plano y cada concepto. El rechazo lleva motivo.

- Si algo queda rechazado, el contrato pasa a `requiere_cambios`.
- Si todos los conceptos quedan autorizados y no hay planos pendientes o rechazados, pasa a `autorizado`.
- Si todavía hay pendientes y no hay rechazos, sigue en `enviado`.

Las fotos no entran en esa decisión. Los planos del concepto sí.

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
