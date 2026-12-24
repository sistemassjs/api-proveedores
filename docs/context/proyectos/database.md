# Proyectos — Base de datos

## Models / tablas

| Model | Tabla | Rol |
|-------|-------|-----|
| `Proyecto` | `proyectos` | Espacio del encargo |
| `ProyectoEmpresa` | `proyecto_empresas` | Participación / invitación (sin rol) |
| `ProyectoAccion` | `proyecto_acciones` | Historial de acciones del proyecto, contratos y piezas |

## Proyecto

| Columna | Notas |
|---------|--------|
| `empresa_crea_id` | FK `proveedores`. Quién creó el registro. `restrictOnDelete` |
| `folio` | Entero consecutivo por `empresa_crea_id` (único compuesto). Etiqueta API `PRY-001`. Auto al crear; editable manual |
| `nombre` | Texto, máx. 160 |
| `clave` | Nullable, máx. 64. Código corto (A-Z, 0-9, `._-`). Único por empresa creadora cuando no es null |
| `descripcion` | Nullable, text |
| `notas_internas` | Nullable, text. Notas del equipo (no sustituyen descripción) |
| `estado` | `activo` \| `cerrado` (default `activo`). `cerrado` es la baja: el listado operativo no lo muestra |
| `plazo_estimado` | Fecha, nullable. La UI de alta y configuración ya no pide este campo |
| `fecha_inicio` | Fecha, nullable. Inicio del proyecto; distinta de las fechas del contrato |
| `direccion_obra` | Nullable, máx. 500 |
| `direccion_obra_lat` | Nullable, decimal 10,7. Latitud del punto de obra |
| `direccion_obra_lng` | Nullable, decimal 10,7. Longitud del punto de obra |
| `creado_por_user_id` | FK `users`, nullable |

Relaciones: `empresaCrea`, `creadoPor`, `empresas` (`ProyectoEmpresa`), `contratosPieza` (contratos del dominio QC; tabla actual `contratos_pieza`), `piezasTerminadas` (producción; tabla `piezas_terminadas`).

Filtros listado: `search` (nombre, clave, folio, dirección), `estado`. Si no viene `estado`, el listado devuelve solo `activo`.

## ProyectoEmpresa

| Columna | Notas |
|---------|--------|
| `proyecto_id` | Cascade al borrar el proyecto |
| `proveedor_id` | FK `proveedores`. `restrictOnDelete` |
| `estado` | `pendiente` \| `aceptado` \| `rechazado` |
| `invitado_en` | Nullable datetime |
| `respondido_en` | Nullable datetime |

Unique `(proyecto_id, proveedor_id)`.

Al crear el proyecto se inserta la empresa creadora con `estado = aceptado` (sin invitación a sí misma).

## Contratos (FK)

`contratos_pieza.proyecto_id` → `proyectos.id` (**obligatorio**). La columna texto legacy `proyecto` se elimina tras backfill.

Ver [control-calidad/database.md](../control-calidad/database.md).
