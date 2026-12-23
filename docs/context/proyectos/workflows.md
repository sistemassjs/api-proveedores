# Proyectos — Flujos

## Crear

1. Gerente/supervisor de la empresa activa crea el proyecto (nombre obligatorio).
2. Se registra `empresa_crea_id` = empresa de la ruta.
3. Se inserta `proyecto_empresas` con esa empresa en `aceptado`.

## Invitar

1. Una empresa ya participante (`aceptado`) invita a otra (`proveedor_id` distinto).
2. Antes puede buscar candidatas con `GET …/empresas-para-invitar` (excluye aceptadas/pendientes y a sí misma).
3. Alta o actualización de `proyecto_empresas` a `pendiente`; `invitado_en` = now.
4. Push y aviso en bandeja a gerente/supervisor de la empresa invitada (app `gestion`; `proveedor_id` de la invitada; deep-link al detalle). El push sale aunque falle el aviso en tiempo real, con el mismo formato FCM de presupuestos: `title` y `body`. El rol se toma de la membresía y, si falta, del rol de la cuenta.
5. Si el estado era `rechazado`, `invitar` de nuevo lo deja en `pendiente` (reinvitar).

## Cancelar invitación

1. Una empresa participante `aceptado` cancela una invitación aún `pendiente` (`proveedor_id` de la invitada).
2. Se elimina el registro en `proyecto_empresas`.
3. La empresa vuelve a aparecer en `empresas-para-invitar`.

## Reenviar invitación

1. Una empresa participante `aceptado` reenvía una invitación aún `pendiente`.
2. Se actualiza `invitado_en` y se vuelve a avisar a gerente y supervisor de la invitada.
3. El estado sigue `pendiente`.

## Quitar empresa

1. Una empresa participante `aceptado` quita a otra que esté `aceptado` o `rechazado`.
2. No se puede quitar a la empresa creadora.
3. Se elimina el vínculo en `proyecto_empresas`. Los contratos de esa empresa se conservan.
4. Si esa empresa tiene un contrato abierto (cualquier estado distinto de `completado`), la app lo advierte antes de confirmar. La API no bloquea la baja del vínculo.

## Contestar

1. La empresa invitada (ruta `{proveedor}` = ella) contesta con `aceptar: true|false` desde el detalle (banner) o API.
2. Solo aplica si está en `pendiente`.
3. `aceptado` o `rechazado`; `respondido_en` = now.
4. Rechazar no borra el proyecto ni bloquea a la creadora; para volver hace falta reinvitar.
5. Se avisa a gerente y supervisor de las empresas que ya aceptaron, salvo la que contestó. El aviso indica si aceptó o rechazó y abre el detalle del proyecto. Tipo: `proyecto-invitacion-respuesta`.

## Contratos / QC

Solo con participación relevante y `proyecto_id` del proyecto. Ver [control-calidad/workflows.md](../control-calidad/workflows.md).

## Producción

El tablero y el registro de pieza terminada viven en el proyecto. Ver el flujo de pieza terminada en control de calidad.

## Dar de baja

1. Solo la empresa creadora da de baja el proyecto (`DELETE`).
2. El estado pasa a `cerrado`. No se borran contratos, piezas ni empresas.
3. El listado operativo solo muestra proyectos `activo`. Un proyecto dado de baja responde como no encontrado.
4. Si hay contratos abiertos (estado distinto de `completado`), la app lo advierte antes de confirmar. La baja se permite igual.
