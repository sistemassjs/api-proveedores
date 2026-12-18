# Proyectos — Base de datos

## Models / tablas

| Model | Tabla | Rol |
|-------|-------|-----|
| `Proyecto` | `proyectos` | Espacio del encargo |
| `ProyectoEmpresa` | `proyecto_empresas` | Participación / invitación (sin rol) |

## Proyecto

| Columna | Notas |
|---------|--------|
| `empresa_crea_id` | FK `proveedores`. Quién creó el registro. `restrictOnDelete` |
| `nombre` | Texto, máx. 160 |
| `descripcion` | Nullable, text |
| `estado` | `activo` \| `cerrado` (default `activo`) |
| `plazo_estimado` | Fecha, nullable |
| `creado_por_user_id` | FK `users`, nullable |

Relaciones: `empresaCrea`, `creadoPor`, `empresas` (`ProyectoEmpresa`), `contratosPieza` (contratos del dominio QC; tabla actual `contratos_pieza`).

Filtros listado: `search` (nombre), `estado`.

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
