# Proyectos — Flujos

## Crear

1. Gerente/supervisor de la empresa activa crea el proyecto (nombre obligatorio).
2. Se registra `empresa_crea_id` = empresa de la ruta.
3. Se inserta `proyecto_empresas` con esa empresa en `aceptado`.

## Invitar

1. Una empresa ya participante (`aceptado`) invita a otra (`proveedor_id` distinto).
2. Antes puede buscar candidatas con `GET …/empresas-para-invitar` (excluye aceptadas/pendientes y a sí misma).
3. Alta o actualización de `proyecto_empresas` a `pendiente`; `invitado_en` = now.
4. Push y aviso en bandeja a gerente/supervisor de la empresa invitada (app `gestion`; `proveedor_id` de la invitada; deep-link al detalle). El push sale aunque falle el aviso en tiempo real. El rol se toma de la membresía y, si falta, del rol de la cuenta.
5. Si el estado era `rechazado`, `invitar` de nuevo lo deja en `pendiente` (reinvitar).

## Cancelar invitación

1. Una empresa participante `aceptado` cancela una invitación aún `pendiente` (`proveedor_id` de la invitada).
2. Se elimina el registro en `proyecto_empresas`.
3. La empresa vuelve a aparecer en `empresas-para-invitar`.

## Contestar

1. La empresa invitada (ruta `{proveedor}` = ella) contesta con `aceptar: true|false` desde el detalle (banner) o API.
2. Solo aplica si está en `pendiente`.
3. `aceptado` o `rechazado`; `respondido_en` = now.
4. Rechazar no borra el proyecto ni bloquea a la creadora; para volver hace falta reinvitar.

## Contratos / QC

Solo con participación relevante y `proyecto_id` del proyecto. Ver [control-calidad/workflows.md](../control-calidad/workflows.md).

## Producción

El tablero y el registro de pieza terminada viven en el proyecto. Ver el flujo de pieza terminada en control de calidad.

## Eliminar proyecto

MVP: solo la empresa creadora; preferible exigir que no haya contratos, o cascade según migración. Detalle de implementación en el controller.
