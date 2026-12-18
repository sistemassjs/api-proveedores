# Control de calidad — API

Prefijo canónico: `proveedores/{proveedor}/proyectos/{proyecto}/contratos`

> Legacy `proveedores/{proveedor}/contratos-pieza` — **deprecado**; migrar clientes al prefijo anidado.

Contenedor: [proyectos/api.md](../proyectos/api.md).

Archivo: `routes/segmented/gerente.php`. Middleware: `auth:sanctum`, rol del grupo proveedor y `proveedor.access`.

El controlador además exige rol de membresía `GERENTE` o `SUPERVISOR` y `tieneAccesoAProveedor`. Ventas y auxiliar reciben 403.

Respuesta `ApiResponse`: `status`, `code`, `message`, `data`, `errors`.

Controlador: `ProveedorContratoPiezaController` (rename a contratos pendiente).
Servicio: `App\Services\ControlCalidad\ContratoPiezaGeneracionService` (generación de piezas).
Resources: `App\Http\Resources\ControlCalidad\`.
Requests: `App\Http\Requests\ControlCalidad\`.

## Rutas

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/empresas` | Buscar empresa cliente (`search`, `page`, `per_page`) paginado |
| `POST` | `/vista-previa` | Claves y series sin guardar (generación de piezas) |
| `GET` | `/` | Listado **de ese proyecto** |
| `POST` | `/` | Crear borrador (`proyecto_id` = ruta) |
| `GET` | `/{contrato}` | Detalle |
| `PUT` | `/{contrato}` | Editar borrador o requiere cambios |
| `DELETE` | `/{contrato}` | Borrar borrador |
| `POST` | `/{contrato}/enviar` | Enviar |
| `POST` | `/{contrato}/archivos` | Plano o foto del contrato |
| `POST` | `/{contrato}/piezas/{pieza}/archivos` | Planos del ítem generado |
| `DELETE` | `/{contrato}/archivos/{archivo}` | Quitar archivo editable |
| `POST` | `/{contrato}/tipos/{tipo}/autorizar` | Empresa cliente |
| `POST` | `/{contrato}/tipos/{tipo}/rechazar` | Body `motivo` |
| `POST` | `/{contrato}/archivos/{archivo}/autorizar` | Solo `alcance = plano` |
| `POST` | `/{contrato}/archivos/{archivo}/rechazar` | Body `motivo` |

Quien genera opera con su `proveedor` en la ruta. Quien autoriza opera con el `proveedor` de la empresa cliente. Un contrato que no es de esa empresa o de ese proyecto responde 404. Un borrador visto como cliente responde 404.

## Listado

Query: `segmento=generados|recibidos` (default `generados`), `search`, `estado`, `plazo_desde`, `plazo_hasta` (`YYYY-MM-DD`), `sort_by` (`proyecto`, `estado`, `plazo_estimado`, `created_at`), `order`, `page`, `per_page` (máx. 50).

`recibidos` excluye `borrador`.

`meta.segment_counts`: `generados`, `recibidos` y, sobre el segmento activo, `borrador`, `enviado`, `autorizado`, `requiere_cambios`, `completado`.

## Cuerpo al crear o editar

```json
{
  "empresa_cliente_id": 20,
  "plazo_estimado": "2026-12-31",
  "tipos": [
    {
      "nombre": "Marco",
      "clave_base": "mnt-190-20430",
      "piezas_por_kit": 3,
      "prefijo_serie": "sjs",
      "kits": [5, 6]
    }
  ]
}
```

`proyecto_id` sale de la ruta (no va en el body). `empresa_cliente_id` tiene que existir, ser distinta de la empresa de la ruta y preferible participante `aceptado` del proyecto. Clave y prefijo: letras, números y guiones. `piezas_por_kit` de 1 a 99. Los kits de un tipo no se repiten.

## Archivos

`multipart`. Plano o foto: campo `archivo` y `alcance` (`plano` o `foto`). Plano de pieza: solo `archivo`.

PDF, JPG, PNG o WEBP. Máximo 10 MB.

## Respuesta

Listado: `proyecto_id` / proyecto breve, empresas, plazo, estado, conteos y avance (terminadas en 0).

Detalle: tipos con autorización, kits e ítems generados (clave, serie, archivos), planos y fotos con URL.

La vista previa devuelve los bloques ya expandidos, sin id de base de datos.
