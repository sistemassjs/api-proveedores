# Control de calidad — Flujos

## Generar

1. Desde un **proyecto** (participación `aceptado`), la empresa activa elige otra empresa cliente.
2. Indica plazo opcional y uno o más conceptos (API: `tipos`; el proyecto ya viene de la ruta).
3. Cada concepto trae nombre, clave, cantidad a fabricar, unidad, planos y especificaciones de fabricación y de control de calidad.
4. Cada concepto lleva al menos un plano. Opcional: fotos de referencia y términos y condiciones.
5. El contrato queda en `borrador` con `proyecto_id` obligatorio. No se generan piezas ni series por unidad.

## Editar y borrar

Genera o Cliente pueden editar el contrato en cualquier estado en que lo vean. Editar actualiza los conceptos y conserva los planos de los conceptos que siguen en el contrato. Si se quita un concepto, se quitan sus planos. Los planos generales anteriores y las fotos del contrato se conservan.

Solo se borra en `borrador`. Se eliminan los archivos del disco y el registro.

## Enviar

Hace falta al menos un concepto. Cada concepto necesita al menos un plano. Un contrato anterior que todavía tiene planos generales puede enviarse con esos planos.

No se puede quitar el último plano del contrato.

Al enviar:

- las autorizaciones de conceptos (API `tipos`) y de planos vuelven a `pendiente`;
- el estado pasa a `enviado`;
- se avisa al gerente y al supervisor activos de la empresa cliente, en la app Gestión Plus (`forClientApps('gestion')`).

La empresa cliente no ve borradores.

## Autorizar

Con el contrato en `enviado`, la empresa cliente autoriza o rechaza cada plano y cada concepto. El rechazo lleva motivo.

- Si algo queda rechazado, el contrato pasa a `requiere_cambios`.
- Si todos los conceptos quedan autorizados y no hay planos pendientes o rechazados, pasa a `autorizado`.
- Si todavía hay pendientes y no hay rechazos, sigue en `enviado`.

Las fotos no entran en esa decisión. Los planos del concepto sí.

Desde `requiere_cambios` la empresa que generó el contrato corrige y vuelve a enviar. El envío limpia las autorizaciones anteriores.

## Completado

El valor `completado` existe en el dominio (filtro y `segment_counts`) para cuando el contrato cierre tras el control de fabricación. En esta entrega **ningún flujo lo asigna todavía**: la lógica de `borrador`, `enviado`, `autorizado` y `requiere_cambios` se mantiene.
