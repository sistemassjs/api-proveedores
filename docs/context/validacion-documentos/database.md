# Validación de documentos — Base de datos

Conexión `mysql5`. Modelo `DocumentoValidado`.

## `documentos_validados`

| Columna | Notas |
|---------|--------|
| `id` | PK |
| `proveedor_id` | Nullable. FK `proveedores`, `nullOnDelete` |
| `token` | Único. Va en la URL pública y en el QR |
| `titulo` | Nombre del archivo sin extensión, o título inicial |
| `folio` / `tipo` / `destinatario` / `lugar` | Opcionales |
| `empresa_nombre` | Snapshot del emisor |
| `fecha_documento` | Date nullable |
| `estatus` | `valido` (default) \| `revocado` |
| `archivo_nombre` | Nombre original del PDF |
| `archivo_ruta` | Ruta en disk `public` (`documentos-validados/{proveedor_id}/…`) |
| `archivo_mime` | Típico `application/pdf` |
| `created_by_user_id` | Usuario que cargó el PDF |
| `timestamps` | |

Filtro de listado: `search` (título, nombre de archivo, folio).

Migraciones: `2026_12_24_114716_create_documentos_validados_table`, `2026_12_24_115105_add_archivo_to_documentos_validados_table`.
