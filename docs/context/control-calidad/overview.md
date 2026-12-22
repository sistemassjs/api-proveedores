# Control de calidad — Overview

Dominio **aislado** bajo **Proyectos**. Los contratos (recurso API `contratos`) existen **solo** dentro de un proyecto. Una empresa genera el contrato y la otra autoriza planos y conceptos (API: `tipos`).

El contrato **no** lleva el control de producción. No genera una pieza, clave ni serie por cada unidad. Cada concepto indica la cantidad a fabricar, sus planos y las especificaciones de fabricación y de control de calidad.

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Contenedor: [proyectos/](../proyectos/). Plataforma: empresas (`proveedores`), usuarios, storage y avisos de la app `gestion`.

## Propósito

Cargar un contrato con conceptos (API `tipos`), cantidad, planos y especificaciones, y dejar que la empresa cliente autorice o rechace.

La pieza terminada (foto, ubicación, confirmación del dispositivo) y las fichas de revisión quedan en este mismo dominio, todavía sin modelo ni ruta. El seguimiento de fabricación no forma parte del alta del contrato.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contenedor Proyecto + invitaciones | **Hecho** (API) — ver [proyectos/](../proyectos/) |
| Contrato solo bajo `proyecto_id` | **Hecho** (API) |
| Prefijo API `…/proyectos/{proyecto}/contratos` | **Hecho** (legacy `contratos-pieza` eliminado) |
| Conceptos con cantidad, planos y especificaciones | **Hecho** (API) |
| Planos del concepto (al menos uno por concepto) | **Hecho** (API) |
| Envío y autorización por plano y por concepto | **Hecho** (API) |
| Aviso a gerencia y supervisión de la empresa cliente | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** |
| Registro de pieza terminada | **Pendiente** |
| Fichas de revisión | **Pendiente** |

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran. No hay roles nuevos de proyecto.

- Quien genera crea, edita el contrato, sube archivos y envía.
- La empresa cliente consulta lo recibido (sin borradores), puede editar el contrato y autoriza o rechaza.
- Ambas deben estar en el proyecto (participación `aceptado`), salvo reglas de transición documentadas en proyectos.

## Concepto

Por cada concepto el contrato guarda:

- nombre y clave
- cantidad a fabricar (1…N) y unidad de medida
- planos del concepto
- especificaciones de fabricación
- especificaciones de control de calidad

La `clave_base` no se repite entre conceptos del mismo contrato. La cantidad no se desglosa en ítems numerados.

## Avance

Contratadas = suma de la cantidad de cada concepto. Terminadas = 0 hasta el registro de pieza terminada. Pendientes = contratadas.

## Lectura

| Tema | Archivo |
|------|---------|
| Proyectos (contenedor) | [proyectos/overview.md](../proyectos/overview.md) |
| Tablas y modelos | [database.md](./database.md) |
| Estados y autorización | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas previstas | [front.md](./front.md) |
