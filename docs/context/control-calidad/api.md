# Control de calidad — API

Prefijo: `proveedores/{proveedor}/proyectos/{proyecto}/contratos`

Único path válido. El legacy `…/contratos-pieza` fue **eliminado**.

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
| `PUT` | `/{contrato}` | Editar (Genera o Cliente; cualquier estado visible) |
| `DELETE` | `/{contrato}` | Borrar borrador |
| `POST` | `/{contrato}/enviar` | Enviar. Requiere al menos un concepto con piezas. Los planos son opcionales. |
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
  "uuid": "550e8400-e29b-41d4-a716-446655440000",
  "descripcion": "Estructura Principal De Nave",
  "empresa_cliente_id": 20,
  "plazo_estimado": "2026-12-31",
  "tipos": [
    {
      "nombre": "Marco",
      "clave_base": "mnt-190-20430",
      "cantidad": 6,
      "unidad_medida": "Pieza"
    }
  ]
}
```

`proyecto_id` sale de la ruta (no va en el body). `uuid` opcional al crear (si falta, lo genera el API). `nombre` obligatorio (identificador del contrato); se guarda tal como lo envía el usuario. `folio` lo asigna el API al crear (consecutivo por proyecto; etiqueta `CTR-001`). Preview: `GET …/contratos/next-folio`. `empresa_cliente_id` tiene que existir, ser distinta de la empresa de la ruta y preferible participante `aceptado` del proyecto. `clave_base`: letras, números y guiones; no se repite entre tipos del mismo contrato. `cantidad` 1–9999. `unidad_medida` snapshot (códigos catálogo PPTOs, p. ej. `pza`; sin Title Case).

## Archivos

`multipart`. Plano o foto: campo `archivo` y `alcance` (`plano` o `foto`). Plano de pieza: solo `archivo`.

PDF, JPG, PNG o WEBP. Máximo 10 MB.

## Respuesta

Listado: `proyecto_id` / proyecto breve, empresas, plazo, estado, conteos y avance (terminadas en 0).

Detalle: `uuid`, `descripcion`, tipos con autorización, cantidad/unidad e ítems generados (clave, serie, archivos), planos y fotos con URL.

La vista previa devuelve los bloques ya expandidos, sin id de base de datos.
