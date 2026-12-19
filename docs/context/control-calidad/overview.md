# Control de calidad — Overview

Dominio **aislado** bajo **Proyectos**. Los contratos (recurso API `contratos`) existen **solo** dentro de un proyecto. Una empresa genera el contrato y la otra autoriza planos y conceptos (API: `tipos`); el MVP incluye **generación de piezas** (clave/serie por cantidad).

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Contenedor: [proyectos/](../proyectos/). Plataforma: empresas (`proveedores`), usuarios, storage y avisos de la app `gestion`.

## Propósito

Cargar un contrato con conceptos (API `tipos`; piezas generadas en el MVP), generar clave y serie, adjuntar planos y dejar que la empresa cliente autorice o rechace.

La pieza terminada (foto, ubicación, confirmación del dispositivo) y las fichas de revisión quedan en este mismo dominio, todavía sin modelo ni ruta.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contenedor Proyecto + invitaciones | **Hecho** (API) — ver [proyectos/](../proyectos/) |
| Contrato solo bajo `proyecto_id` | **Hecho** (API) |
| Prefijo API `…/proyectos/{proyecto}/contratos` | **Hecho** (legacy `contratos-pieza` eliminado) |
| Tipos, cantidad/unidad y series generadas | **Hecho** (API) |
| Planos, fotos y planos opcionales por ítem | **Hecho** (API) |
| Envío y autorización por plano y por tipo | **Hecho** (API) |
| Aviso a gerencia y supervisión de la empresa cliente | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** (pendiente reubicar bajo proyectos) |
| Registro de pieza terminada | **Pendiente** |
| Fichas de revisión | **Pendiente** |

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran. No hay roles nuevos de proyecto.

- Quien genera crea, edita el contrato, sube archivos y envía.
- La empresa cliente consulta lo recibido (sin borradores), puede editar el contrato y autoriza o rechaza.
- Ambas deben estar en el proyecto (participación `aceptado`), salvo reglas de transición documentadas en proyectos.

## Numeración (generación de piezas)

La empresa indica, por cada tipo: clave base, cantidad (1…N) y unidad de medida (texto).

Por cada consecutivo `1…cantidad` el sistema guarda:

- clave `{clave_base}-{01…}`
- serie igual a la clave

La `clave_base` no se repite entre tipos del mismo contrato; la serie queda única. Ejemplo: clave `mnt-190-20430`, cantidad 3 → `mnt-190-20430-01` … `mnt-190-20430-03`.

## Avance

Contratadas = piezas del tipo. Terminadas = 0 hasta el registro de pieza terminada. Pendientes = contratadas.

## Lectura

| Tema | Archivo |
|------|---------|
| Proyectos (contenedor) | [proyectos/overview.md](../proyectos/overview.md) |
| Tablas y modelos | [database.md](./database.md) |
| Estados y autorización | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas previstas | [front.md](./front.md) |
