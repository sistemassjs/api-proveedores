# Validación de documentos — API

## Empresa (auth)

Prefijo: `proveedores/{proveedor}/documentos-validados`. Middleware: `auth:sanctum`, roles de proveedor, `proveedor.access`. Controlador: `ProveedorDocumentoValidadoController`.

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/` | Listado de documentos certificados de la empresa (`search`, `per_page`) |
| `POST` | `/` | Carga PDF (`archivo`, máx. 20 MB) y nombre (`titulo`) del certificado |
| `GET` | `/{documentoValidado}/qr` | PNG: QR arriba y leyenda `Certificado Gestión Plus` debajo |
| `PATCH` | `/{documentoValidado}` | Actualiza el nombre (`titulo`) del certificado |
| `DELETE` | `/{documentoValidado}` | Elimina el documento y su PDF |

El QR apunta a `{APP_FRONTEND_URL}/public/documento/{token}`.

## Público (sin auth)

Throttle `60,1`. Controlador: `DocumentoValidadoPublicController`.

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `public/documentos/{token}` | Datos del sello |
| `GET` | `public/documentos/{token}/pdf` | PDF original inline |

### Payload `GET public/documentos/{token}`

- `token`, `titulo`, `folio`, `tipo`
- `empresa_nombre`, `destinatario`, `fecha_documento`, `lugar`
- `estatus`, `valido`
- `sello`: `Documento certificado por Gestión Plus` o `Este sello ya no es válido`
- `tiene_pdf`, `archivo_nombre`
- `registrado_en`

Token inexistente → 404. Sello `revocado` responde 200 con `valido: false`; el PDF público no se entrega.
