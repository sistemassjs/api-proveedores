# Control de calidad — Base de datos

Migración: `2026_12_12_144945_create_contratos_pieza_tables`.

## Models / tablas

| Model | Tabla | Rol |
|-------|-------|-----|
| `ContratoPieza` | `contratos_pieza` | Contrato entre dos empresas |
| `ContratoPiezaTipo` | `contrato_pieza_tipos` | Tipo capturado en el formulario y su autorización |
| `PiezaContrato` | `piezas_contrato` | Pieza generada (clave y serie) |
| `ArchivoContratoPieza` | `archivos_contrato_pieza` | Plano, foto o plano de una pieza |

No hay modelo de historial ni lista de usuarios por contrato. El aviso al enviar va al gerente y al supervisor de la empresa cliente.

## ContratoPieza

| Columna | Notas |
|---------|--------|
| `empresa_genera_id` | FK `proveedores`. Quien crea el contrato. `restrictOnDelete` |
| `empresa_cliente_id` | FK `proveedores`. Otra empresa. `restrictOnDelete` |
| `proyecto` | Texto, máx. 160 |
| `plazo_estimado` | Fecha, nullable |
| `estado` | `borrador` \| `enviado` \| `autorizado` \| `requiere_cambios` \| `completado` |
| `creado_por_user_id` | FK `users`, nullable |

Relaciones: `empresaGenera`, `empresaCliente`, `creadoPor`, `tipos`, `piezas`, `archivos`.

Filtros de listado: `search` (proyecto), `estado`, `empresa_genera_id`, `empresa_cliente_id`, `plazo_desde` y `plazo_hasta` (`YYYY-MM-DD` sobre `plazo_estimado`).

En `Proveedor`: `contratosPiezaGenerados()` y `contratosPiezaRecibidos()`.

La cantidad contratada no es columna: es el conteo de `piezas_contrato`.

## ContratoPiezaTipo

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade al borrar el contrato |
| `orden` | Orden del formulario |
| `nombre` | Tipo de pieza |
| `clave_base` | Sin consecutivo. Ej. `mnt-190-20430` |
| `piezas_por_kit` | 1–99. Tope del consecutivo |
| `prefijo_serie` | Lo indica la empresa. Ej. `sjs` |
| `estado_autorizacion` | `pendiente` \| `autorizado` \| `rechazado` |
| `autorizado_por_user_id` | Usuario de la empresa cliente |
| `autorizado_en` | Fecha y hora |
| `motivo_rechazo` | Obligatorio al rechazar |

Los kits no se guardan en el tipo. Salen de `piezas_contrato.numero_kit`.

## PiezaContrato

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade |
| `contrato_pieza_tipo_id` | Cascade |
| `orden` | Orden de generación |
| `numero_kit` | Paquete |
| `consecutivo` | 1, 2, 3… Se muestra a dos dígitos |
| `clave` | `{clave_base}-{consecutivo}` |
| `serie` | `{prefijo}-{numero_kit}-{consecutivo}` |

Única por `(contrato_pieza_id, serie)`.

Al editar un borrador o un contrato que requiere cambios, el servicio borra los planos de pieza y vuelve a crear tipos y piezas.

## ArchivoContratoPieza

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade |
| `pieza_contrato_id` | Nullable. Solo si `alcance = plano_pieza`. `nullOnDelete` |
| `alcance` | `plano` \| `foto` \| `plano_pieza` |
| `nombre` | Nombre original |
| `ruta` | Disco `public`, carpeta `control-calidad/contratos/{id}` |
| `estado_autorizacion` | Solo en `plano`: `pendiente` \| `autorizado` \| `rechazado` |
| `autorizado_por_user_id` / `autorizado_en` / `motivo_rechazo` | Solo en `plano` |

`foto` y `plano_pieza` no se autorizan. `plano_pieza` puede no existir.

La URL pública sale de `PublicStorageUrl` en el resource. El modelo no expone la ruta como URL.
