# Control de calidad — Overview

Dominio **aislado** bajo **Proyectos**. Los contratos (recurso API `contratos`) existen **solo** dentro de un proyecto. Una empresa genera el contrato y la otra autoriza planos y conceptos (API: `tipos`).

El contrato **no** lleva el control de producción. No genera una pieza, clave ni serie por cada unidad. Cada concepto indica la cantidad a fabricar. Material, especificaciones, acabado, control de calidad, planos y anexos son opcionales.

La producción vive en el proyecto, aparte del detalle del contrato. El apartado **Producción** muestra el avance de los contratos visibles y las piezas terminadas. El contrato solo indica a qué acuerdo pertenece cada pieza. El registro no espera a que el contrato quede `autorizado`.

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Contenedor: [proyectos/](../proyectos/). Plataforma: empresas (`proveedores`), usuarios, storage, avisos de la app `gestion`, constancia fiscal, cuentas bancarias y tarjetas de presentación de la empresa de la ruta.

## Propósito

Cargar un contrato con conceptos (API `tipos`) y cantidad, y dejar que la empresa cliente autorice o rechace. Planos, anexos y especificaciones de cada concepto son opcionales.

La pieza terminada se registra en producción con contrato, foto, ubicación del dispositivo, usuario y fecha. No se precrean piezas numeradas y no se exige un concepto. No se pueden registrar más piezas que la cantidad solicitada del contrato. Las fichas de revisión de control de calidad siguen pendientes.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contenedor Proyecto + invitaciones | **Hecho** (API) — ver [proyectos/](../proyectos/) |
| Contrato solo bajo `proyecto_id` | **Hecho** (API) |
| Prefijo API `…/proyectos/{proyecto}/contratos` | **Hecho** (legacy `contratos-pieza` eliminado) |
| Conceptos con cantidad, características de fabricación y control de calidad | **Hecho** (API) |
| Planos y anexos del concepto, ambos opcionales | **Hecho** (API) |
| Envío y autorización por plano y por concepto | **Hecho** (API) |
| Aviso al enviar, al aceptar o rechazar, y al modificar el contrato | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** |
| Sello de acuerdo al aceptar y PDF A4 con márgenes de 25 mm | **Hecho** |
| Términos configurables del contrato de fabricación y datos de cada empresa con su consentimiento | **Hecho** |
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
- material, opcional y visible en el concepto
- a partir de especificaciones, el resto queda opcional: especificaciones, acabado, otras características, control de calidad, planos y anexos
- los planos, si existen, se autorizan; los anexos no se autorizan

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
