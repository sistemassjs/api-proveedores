# Control de calidad — Overview

Dominio **aislado**. Contratos de piezas entre dos empresas de Gestión Plus: una genera el contrato y la otra autoriza planos y tipos de pieza.

No usa catálogo, solicitudes de pago, presupuestos ni cotizaciones. Solo plataforma: empresas (`proveedores`), usuarios, storage y avisos de la app `gestion`.

## Propósito

Cargar un contrato con tipos de pieza, generar la clave y la serie de cada pieza, adjuntar planos y dejar que la empresa cliente autorice o rechace.

La pieza terminada (foto, ubicación, confirmación del dispositivo) y las fichas de revisión quedan en este mismo dominio, todavía sin modelo ni ruta.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Contrato entre dos empresas cualquiera | **Hecho** (API) |
| Tipos de pieza, kits y series generadas | **Hecho** (API) |
| Planos, fotos y planos opcionales por pieza | **Hecho** (API) |
| Envío y autorización por plano y por tipo | **Hecho** (API) |
| Aviso a gerencia y supervisión de la empresa cliente | **Hecho** (API) |
| Listado, formulario y detalle en la PWA | **Hecho** | Menú Contratos, gerente y supervisor |
| Registro de pieza terminada | **Pendiente** |
| Fichas de revisión | **Pendiente** |

## Quién opera

Gerente y supervisor de la empresa de la ruta. Ventas y auxiliar no entran. No hay roles nuevos.

- Quien genera crea, edita el borrador, sube archivos y envía.
- La empresa cliente consulta lo recibido (sin borradores) y autoriza o rechaza.

## Numeración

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
| Tablas y modelos | [database.md](./database.md) |
| Estados y autorización | [workflows.md](./workflows.md) |
| Rutas | [api.md](./api.md) |
| Pantallas previstas | [front.md](./front.md) |
