# Control de calidad — Overview

Dominio **aislado** bajo **Proyectos**. Los contratos (recurso API `contratos`) existen **solo** dentro de un proyecto. Una empresa genera el contrato y la otra autoriza planos y tipos; el MVP incluye **generación de piezas** (clave/serie/kits).

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Contenedor: [proyectos/](../proyectos/). Plataforma: empresas (`proveedores`), usuarios, storage y avisos de la app `gestion`.

## Propósito

Cargar un contrato con tipos (piezas en el MVP), generar clave y serie, adjuntar planos y dejar que la empresa cliente autorice o rechace.

La pieza terminada (foto, ubicación, confirmación del dispositivo) y las fichas de revisión quedan en este mismo dominio, todavía sin modelo ni ruta.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contenedor Proyecto + invitaciones | **En curso** — ver [proyectos/](../proyectos/) |
| Contrato solo bajo `proyecto_id` | **En curso** |
| Prefijo API `…/proyectos/{proyecto}/contratos` | **En curso** (depreca `contratos-pieza`) |
| Tipos, kits y series generadas | **Hecho** (API) |
| Planos, fotos y planos opcionales por ítem | **Hecho** (API) |
| Envío y autorización por plano y por tipo | **Hecho** (API) |
| Aviso a gerencia y supervisión de la empresa cliente | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** (pendiente reubicar bajo proyectos) |
| Registro de pieza terminada | **Pendiente** |
| Fichas de revisión | **Pendiente** |

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran. No hay roles nuevos de proyecto.

- Quien genera crea, edita el borrador, sube archivos y envía.
- La empresa cliente consulta lo recibido (sin borradores) y autoriza o rechaza.
- Ambas deben estar en el proyecto (participación `aceptado`), salvo reglas de transición documentadas en proyectos.

## Numeración (generación de piezas)

La empresa indica, por cada tipo: clave base, piezas por kit (1 a 99), prefijo de serie y los kits.

Por cada kit y cada consecutivo el sistema guarda:

- clave `{clave_base}-{01…}`
- serie `{prefijo}-{kit}-{01…}`

Al llegar a las piezas del kit el consecutivo vuelve a `01` y sigue el kit siguiente. La misma clave puede repetirse en otro kit. La serie no se repite dentro del contrato. El paquete del avance es el kit (`numero_kit`).

Ejemplo: clave `mnt-190-20430`, 3 piezas por kit, prefijo `sjs`, kits 5 y 6 → `sjs-5-01` … `sjs-5-03` y `sjs-6-01` … `sjs-6-03`.

## Avance

Contratadas = piezas del tipo o del kit. Terminadas = 0 hasta el registro de pieza terminada. Pendientes = contratadas.

## Lectura

| Tema | Archivo |
|------|---------|
| Proyectos (contenedor) | [proyectos/overview.md](../proyectos/overview.md) |
| Tablas y modelos | [database.md](./database.md) |
| Estados y autorización | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas previstas | [front.md](./front.md) |
