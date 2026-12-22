# Control de calidad — Base de datos

Migración: `2026_12_12_144945_create_contratos_pieza_tables`. Especificaciones y planos del concepto: `2026_12_21_164012_add_especificaciones_y_planos_concepto_to_contratos`.

## Models / tablas

| Model | Tabla | Rol |
|-------|-------|-----|
| `ContratoPieza` (API recurso **contratos**; rename de clase pendiente) | `contratos_pieza` | Contrato entre dos empresas, bajo un proyecto |
| `ContratoPiezaTipo` | `contrato_pieza_tipos` | Concepto (UI) capturado en el formulario y su autorización |
| `PiezaContrato` | `piezas_contrato` | Legacy. El contrato ya no genera un ítem por unidad; al editar se eliminan |
| `ArchivoContratoPieza` | `archivos_contrato_pieza` | Plano del contrato, foto o plano de un concepto |

No hay modelo de historial ni lista de usuarios por contrato. El aviso al enviar va al gerente y al supervisor de la empresa cliente.

Contenedor: [proyectos/database.md](../proyectos/database.md).

## ContratoPieza

| Columna | Notas |
|---------|--------|
| `proyecto_id` | FK `proyectos`. **Obligatorio**. `restrictOnDelete` |
| `empresa_genera_id` | FK `proveedores`. Quien crea el contrato. `restrictOnDelete` |
| `uuid` | UUID único (se genera al crear) |
| `nombre` | Nombre con el que se identifica el contrato |
| `folio` | Consecutivo entero por `proyecto_id` (único compuesto). Etiqueta API `CTR-001` |
| `empresa_cliente_id` | FK `proveedores`. Otra empresa. `restrictOnDelete` |
| `descripcion` | Texto, nullable |
| `plazo_estimado` | Fecha, nullable |
| `terminos` | JSON nullable. Condiciones del contrato (mismo patrón de captura que presupuestos, cláusulas propias de QC) |
| `estado` | `borrador` \| `enviado` \| `autorizado` \| `requiere_cambios` \| `completado` |
| `creado_por_user_id` | FK `users`, nullable |

La columna texto legacy `proyecto` se elimina tras backfill a `proyecto_id`.

Relaciones: `proyecto`, `empresaGenera`, `empresaCliente`, `creadoPor`, `tipos`, `archivos`. `piezas` queda solo para datos legacy.

Filtros de listado: `search` (nombre del proyecto vía relación / id), `estado`, `empresa_genera_id`, `empresa_cliente_id`, `plazo_desde` y `plazo_hasta` (`YYYY-MM-DD` sobre `plazo_estimado`). Scope implícito por `{proyecto}` en la ruta.

En `Proveedor`: `contratosPiezaGenerados()` y `contratosPiezaRecibidos()`.

La cantidad contratada es la suma de `contrato_pieza_tipos.cantidad`. No se cuenta por piezas generadas.

## ContratoPiezaTipo

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade al borrar el contrato |
| `orden` | Orden del formulario |
| `nombre` | Concepto (UI); técnico: tipo |
| `clave_base` | Sin consecutivo. Ej. `mnt-190-20430` |
| `cantidad` | Entero ≥1. Cantidad a fabricar del concepto. No se desglosa en piezas |
| `unidad_medida` | Snapshot texto (ej. `Pieza`, `Metro`). Sin FK a catálogo |
| `especificaciones_fabricacion` | Texto nullable. Especificaciones de fabricación del concepto |
| `especificaciones_control_calidad` | Texto nullable. Especificaciones de control de calidad del concepto |
| `estado_autorizacion` | `pendiente` \| `autorizado` \| `rechazado` |
| `autorizado_por_user_id` | Usuario de la empresa cliente |
| `autorizado_en` | Fecha y hora |
| `motivo_rechazo` | Obligatorio al rechazar |

Relación: `archivos` (planos del concepto).

## PiezaContrato

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade |
| `contrato_pieza_tipo_id` | Cascade |
| `orden` | Orden de generación |
| `numero_kit` | Legacy; siempre `1` en generación actual |
| `consecutivo` | 1…cantidad |
| `clave` | `{clave_base}-{consecutivo}` |
| `serie` | Igual a `clave` (única por contrato; `clave_base` no se repite entre tipos) |

Única por `(contrato_pieza_id, serie)`.

Tabla legacy. Al editar el contrato, el servicio elimina las piezas que hubiera. El concepto conserva su cantidad.

## ArchivoContratoPieza

| Columna | Notas |
|---------|--------|
| `contrato_pieza_id` | Cascade |
| `pieza_contrato_id` | Nullable. Legacy de `plano_pieza`. `nullOnDelete` |
| `contrato_pieza_tipo_id` | Nullable. Solo si `alcance = plano_concepto`. `cascadeOnDelete` |
| `alcance` | `plano` \| `foto` \| `plano_concepto` \| `plano_pieza` (legacy) |
| `nombre` | Nombre original |
| `ruta` | Disco `public`, carpeta `control-calidad/contratos/{id}` |
| `estado_autorizacion` | En `plano` y `plano_concepto`: `pendiente` \| `autorizado` \| `rechazado` |
| `autorizado_por_user_id` / `autorizado_en` / `motivo_rechazo` | En planos autorizables |

`foto` no se autoriza. Cada concepto nuevo lleva al menos un `plano_concepto`. Un contrato debe conservar al menos un plano autorizable. Los `plano` generales quedan para contratos anteriores.

La URL pública sale de `PublicStorageUrl` en el resource. El modelo no expone la ruta como URL.
