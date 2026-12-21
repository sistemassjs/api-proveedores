# Control de calidad — Flujos

## Generar

1. Desde un **proyecto** (participación `aceptado`), la empresa activa elige otra empresa cliente.
2. Indica plazo opcional y uno o más conceptos (API: `tipos`; el proyecto ya viene de la ruta).
3. Cada concepto trae nombre, clave base, cantidad y unidad de medida.
4. `ContratoPiezaGeneracionService` arma clave y serie (generación de piezas). Si una serie se repite, la API responde 422 y no guarda.
5. El contrato queda en `borrador` con `proyecto_id` obligatorio.

La vista previa usa el mismo servicio y no escribe en base de datos.

## Editar y borrar

Genera o Cliente pueden editar el contrato en cualquier estado en que lo vean. Editar vuelve a generar las piezas y quita los planos que estaban en cada pieza. Los planos y fotos del contrato se conservan.

Solo se borra en `borrador`. Se eliminan los archivos del disco y el registro.

## Enviar

Hace falta al menos un concepto con piezas. Los planos son opcionales.

Al enviar:

- las autorizaciones de conceptos (API `tipos`) y de planos vuelven a `pendiente`;
- el estado pasa a `enviado`;
- se avisa al gerente y al supervisor activos de la empresa cliente, en la app Gestión Plus (`forClientApps('gestion')`).

La empresa cliente no ve borradores.

## Autorizar

Con el contrato en `enviado`, la empresa cliente autoriza o rechaza cada plano y cada tipo. El rechazo lleva motivo.

- Si algo queda rechazado, el contrato pasa a `requiere_cambios`.
- Si todos los conceptos quedan autorizados y no hay planos pendientes o rechazados, pasa a `autorizado`. Sin planos, basta con autorizar los conceptos.
- Si todavía hay pendientes y no hay rechazos, sigue en `enviado`.

Fotos y planos de pieza no entran en esa decisión.

Desde `requiere_cambios` la empresa que generó el contrato corrige y vuelve a enviar. El envío limpia las autorizaciones anteriores.

## Completado

El valor `completado` existe en el dominio (filtro y `segment_counts`) para cuando el contrato cierre tras piezas terminadas. En esta entrega **ningún flujo lo asigna todavía**: la lógica de `borrador`, `enviado`, `autorizado` y `requiere_cambios` se mantiene.
