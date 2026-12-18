# Proyectos — API

Prefijo: `proveedores/{proveedor}/proyectos`

Archivo: `routes/segmented/gerente.php`. Middleware: `auth:sanctum`, rol del grupo proveedor y `proveedor.access`.

El controlador exige membresía `GERENTE` o `SUPERVISOR` y `tieneAccesoAProveedor`.

Respuesta `ApiResponse`: `status`, `code`, `message`, `data`, `errors`.

## Rutas del proyecto

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/` | Listado (creados o donde participa) |
| `POST` | `/` | Crear (+ participante creador `aceptado`) |
| `GET` | `/{proyecto}` | Detalle + empresas + conteos |
| `PUT` | `/{proyecto}` | Editar |
| `DELETE` | `/{proyecto}` | Eliminar (reglas: ver workflows) |
| `POST` | `/{proyecto}/invitar` | Body `proveedor_id` → `pendiente` + notificación |
| `POST` | `/{proyecto}/contestar` | Body `aceptar` bool → `aceptado` / `rechazado` |

`{proveedor}` = empresa con la que opera el usuario. Invitar y contestar usan esa identidad.

Reinvitar = volver a llamar `invitar` sobre un `rechazado` (pasa otra vez a `pendiente`).

## Contratos (anidados)

Prefijo canónico:

`proveedores/{proveedor}/proyectos/{proyecto}/contratos`

Detalle en [control-calidad/api.md](../control-calidad/api.md). El path legacy `…/contratos-pieza` se depreca.

## Cuerpo crear / editar proyecto

```json
{
  "nombre": "Departamentos Carranza: Renovación",
  "descripcion": null,
  "plazo_estimado": "2026-12-31",
  "estado": "activo"
}
```

## Invitar / contestar

```json
{ "proveedor_id": 20 }
```

```json
{ "aceptar": true }
```
