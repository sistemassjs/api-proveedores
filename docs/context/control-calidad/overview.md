# Control de calidad — Overview

Dominio **aislado** bajo **Proyectos**. Los contratos (recurso API `contratos`) existen **solo** dentro de un proyecto. Una empresa genera el contrato y la otra autoriza planos y conceptos (API: `tipos`).

El contrato **no** lleva el control de producción. No genera una pieza, clave ni serie por cada unidad. Cada concepto indica la cantidad a fabricar, sus planos y las especificaciones de fabricación y de control de calidad.

La producción vive en el proyecto, aparte del detalle del contrato. El apartado **Producción** muestra el avance de los contratos visibles y las piezas terminadas. El contrato solo indica a qué acuerdo pertenece cada pieza. El registro no espera a que el contrato quede `autorizado`.

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Contenedor: [proyectos/](../proyectos/). Plataforma: empresas (`proveedores`), usuarios, storage y avisos de la app `gestion`.

## Propósito

Cargar un contrato con conceptos (API `tipos`), cantidad, planos y especificaciones, y dejar que la empresa cliente autorice o rechace.

La pieza terminada se registra en producción con contrato, foto, ubicación del dispositivo, usuario y fecha. No se precrean piezas numeradas y no se exige un concepto. No se pueden registrar más piezas que la cantidad solicitada del contrato. Las fichas de revisión de control de calidad siguen pendientes.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contenedor Proyecto + invitaciones | **Hecho** (API) — ver [proyectos/](../proyectos/) |
| Contrato solo bajo `proyecto_id` | **Hecho** (API) |
| Prefijo API `…/proyectos/{proyecto}/contratos` | **Hecho** (legacy `contratos-pieza` eliminado) |
| Conceptos con cantidad, planos y especificaciones | **Hecho** (API) |
| Planos del concepto (al menos uno por concepto) | **Hecho** (API) |
| Envío y autorización por plano y por concepto | **Hecho** (API) |
| Aviso al enviar, al aceptar o rechazar, y al modificar el contrato | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** |
| Tablero de producción y registro de pieza terminada | **Hecho** (API y PWA) |
| Aviso de pieza terminada del fabricante al cliente | **Hecho** (API) |
| Fichas de revisión | **Pendiente** |

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran. No hay roles nuevos de proyecto.

- Quien genera crea, edita el contrato, sube archivos y envía.
- La empresa cliente consulta lo recibido (sin borradores), puede editar el contrato y autoriza o rechaza.
- Ambas deben estar en el proyecto (participación `aceptado`), salvo reglas de transición documentadas en proyectos.
- En producción, gerente y supervisor de cualquiera de las dos empresas del contrato pueden registrar una pieza de un contrato visible, en cualquier estado salvo el borrador que la empresa cliente todavía no ve. Si registra el fabricante, el aviso llega a gerencia y supervisión del cliente que contrata, salvo quien registró.

## Concepto

Por cada concepto el contrato guarda:

- nombre y clave
- cantidad a fabricar (1…N) y unidad de medida
- planos del concepto
- especificaciones de fabricación
- especificaciones de control de calidad

La `clave_base` no se repite entre conceptos del mismo contrato. La cantidad no se desglosa en ítems numerados.

## Avance

Contratadas = suma de la cantidad de cada concepto. Terminadas = piezas terminadas registradas de ese contrato. Pendientes = contratadas menos terminadas, sin bajar de 0. El tablero de producción muestra ese avance de cada contrato visible, también si todavía no está `autorizado`. El detalle del contrato no muestra barra de producción.

## Lectura

| Tema | Archivo |
|------|---------|
| Proyectos (contenedor) | [proyectos/overview.md](../proyectos/overview.md) |
| Tablas y modelos | [database.md](./database.md) |
| Estados y autorización | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas previstas | [front.md](./front.md) |
