# Proyectos — Overview

Dominio **contenedor** en Gestión Plus. Un proyecto es el espacio de un encargo (p. ej. *Departamentos Carranza: Renovación*) donde participan dos o más empresas (en la práctica: 2).

## Propósito

Centralizar lo relacionado a un encargo. En el MVP:

| Apartado | Estado |
|----------|--------|
| Configuración general | Folio, clave, nombre, fecha de inicio, obra, estado, notas |
| Contratos (+ QC: cantidad, planos y especificaciones) | **Obligatorio dentro del proyecto** |
| Producción (UI) | Avance de contratos visibles, pieza terminada y sección de control de calidad |
| Presupuestos | Placeholder / sin FK fina |
| SPP | Placeholder / sin FK fina |

No hay roles dentro del proyecto. Contratos y control de calidad **no existen fuera** de un proyecto.

## Relación con otros dominios

- **Control de calidad / contratos:** viven solo bajo `proyecto_id`. Ver [control-calidad/](../control-calidad/).
- **Presupuestos / SPP:** apartados previstos; sin puente de datos en v1. Ver [cross-domain.md](../cross-domain.md).
- Plataforma: `proveedores`, `users`, notificaciones app `gestion`.

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran.

- Una empresa **crea** el proyecto (queda participante `aceptado`).
- **Invita** a otra empresa → notificación a la invitada. Cuando esa empresa **contesta** (aceptar / rechazar), se avisa a las empresas que ya participan.
- Si rechaza, no pasa nada grave; hay que **volver a invitar** para reintentar.
- Una participante puede **agregar**, **quitar** o **reenviar** la invitación. Si hay un contrato abierto, la app lo advierte.
- La empresa creadora puede **dar de baja** el proyecto. El listado deja de mostrarlo.

## UI

Espacio tipo carpeta: listado de proyectos → detalle del proyecto (solo datos de ese proyecto). Sin “modo sticky” global en toda la PWA.

## Lectura

| Tema | Archivo |
|------|---------|
| Tablas y modelos | [database.md](./database.md) |
| Flujos | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas | [front.md](./front.md) |
