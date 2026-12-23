# Proyectos — API

Prefijo: `proveedores/{proveedor}/proyectos`

Archivo: `routes/segmented/gerente.php`. Middleware: `auth:sanctum`, rol del grupo proveedor y `proveedor.access`.

El controlador exige membresía `GERENTE` o `SUPERVISOR` y `tieneAccesoAProveedor`.

Respuesta `ApiResponse`: `status`, `code`, `message`, `data`, `errors`.

## Rutas del proyecto

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/` | Listado (creados o donde participa). Sin `estado`, solo `activo` |
| `GET` | `/next-folio` | Preview del siguiente folio `PRY-###` de la empresa |
| `POST` | `/` | Crear (+ participante creador `aceptado`; folio auto si no viene) |
| `GET` | `/{proyecto}` | Detalle + empresas (logo de la empresa y datos de contacto) + conteos |
| `GET` | `/{proyecto}/acciones` | Historial de acciones del proyecto, con usuario y empresa |
| `PUT` | `/{proyecto}` | Editar configuración general |
| `DELETE` | `/{proyecto}` | Dar de baja: solo la creadora; pasa a `cerrado` y deja de listarse |
| `GET` | `/{proyecto}/empresas-para-invitar` | Buscar empresas candidatas (`search`, `per_page`) |
| `POST` | `/{proyecto}/invitar` | Body `proveedor_id` → `pendiente` + push y aviso a gerente/supervisor de la invitada |
| `POST` | `/{proyecto}/cancelar-invitacion` | Body `proveedor_id` → elimina participación `pendiente` |
| `POST` | `/{proyecto}/reenviar-invitacion` | Body `proveedor_id` → reenvía el aviso de una invitación `pendiente` |
| `POST` | `/{proyecto}/quitar-empresa` | Body `proveedor_id` → quita participación `aceptado` o `rechazado`. No aplica a la creadora |
| `POST` | `/{proyecto}/contestar` | Body `aceptar` bool → `aceptado` / `rechazado`. Avisa a gerente y supervisor de las empresas que ya participan, salvo la que contestó |

`{proveedor}` = empresa con la que opera el usuario. Invitar y contestar usan esa identidad.

`empresas-para-invitar` exige participación `aceptado` (o ser la creadora). Excluye la empresa activa y las ya `aceptado`/`pendiente`; las `rechazado` sí aparecen (reinvitar).

Reinvitar = volver a llamar `invitar` sobre un `rechazado` (pasa otra vez a `pendiente`).

## Contratos (anidados)

Prefijo canónico:

`proveedores/{proveedor}/proyectos/{proyecto}/contratos`

Detalle en [control-calidad/api.md](../control-calidad/api.md). Path único; no hay `…/contratos-pieza`.

## Producción

Prefijo: `proveedores/{proveedor}/proyectos/{proyecto}/produccion`

Tablero, piezas terminadas y registro de pieza. Detalle en [control-calidad/api.md](../control-calidad/api.md).

## Cuerpo crear / editar proyecto

```json
{
  "nombre": "Departamentos Carranza: Renovación",
  "folio": 12,
  "clave": "CARRANZA-26",
  "descripcion": null,
  "notas_internas": null,
  "fecha_inicio": "2026-01-15",
  "plazo_estimado": "2026-12-31",
  "direccion_obra": "Calle Ejemplo 123, Los Mochis",
  "direccion_obra_lat": 25.7905,
  "direccion_obra_lng": -108.9859,
  "estado": "activo"
}
```

`folio` opcional al crear (si falta, el API asigna el siguiente de la empresa). `clave` se normaliza a mayúsculas. Respuesta incluye `folio_etiqueta` (`PRY-012`).

## Invitar / contestar

```json
{ "proveedor_id": 20 }
```

```json
{ "aceptar": true }
```

Cancelar invitación (misma forma que invitar):

```json
{ "proveedor_id": 20 }
```

Solo si está `pendiente`. Borra el vínculo; se puede volver a invitar.

Reenviar y quitar empresa usan el mismo cuerpo `{ "proveedor_id": 20 }`.

El detalle incluye `contratos_abiertos_count` y, en cada empresa, `contratos_abiertos`. Un contrato abierto es el que no está `completado`.
