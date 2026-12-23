# Control de calidad — API

Prefijo: `proveedores/{proveedor}/proyectos/{proyecto}/contratos`

Único path válido. El legacy `…/contratos-pieza` fue **eliminado**.

Contenedor: [proyectos/api.md](../proyectos/api.md).

Archivo: `routes/segmented/gerente.php`. Middleware: `auth:sanctum`, rol del grupo proveedor y `proveedor.access`.

El controlador además exige rol de membresía `GERENTE` o `SUPERVISOR` y `tieneAccesoAProveedor`. Ventas y auxiliar reciben 403.

Respuesta `ApiResponse`: `status`, `code`, `message`, `data`, `errors`.

Controlador: `ProveedorContratoPiezaController` (rename a contratos pendiente).
Servicio: `App\Services\ControlCalidad\ContratoPiezaGeneracionService` (sincroniza conceptos; no genera piezas por cantidad).
Resources: `App\Http\Resources\ControlCalidad\`.
Requests: `App\Http\Requests\ControlCalidad\`.

## Rutas

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/empresas` | Buscar empresa cliente (`search`, `page`, `per_page`) paginado |
| `POST` | `/vista-previa` | Conceptos sin guardar (cantidad, sin desglose de piezas) |
| `GET` | `/` | Listado **de ese proyecto** |
| `POST` | `/` | Crear borrador (`proyecto_id` = ruta) |
| `GET` | `/{contrato}` | Detalle |
| `GET` | `/{contrato}/historial` | Acciones y versiones del contrato |
| `GET` | `/{contrato}/versiones/{version}` | Contenido de una versión anterior |
| `PUT` | `/{contrato}` | Editar (Genera o Cliente; cualquier estado visible). Conserva la versión previa. Si ya no es borrador, pasa a `requiere_cambios` y avisa a la otra empresa |
| `DELETE` | `/{contrato}` | Borrar borrador. Se rechaza si el contrato ya tiene piezas terminadas. |
| `POST` | `/{contrato}/enviar` | Enviar. Requiere al menos un concepto y un plano por concepto (o planos generales de un contrato anterior). Avisa a gerente y supervisor del cliente |
| `POST` | `/{contrato}/archivos` | Plano o foto del contrato. `titulo` y `descripcion` opcionales |
| `POST` | `/{contrato}/tipos/{tipo}/archivos` | Plano del concepto |
| `POST` | `/{contrato}/piezas/{pieza}/archivos` | Legacy. Planos del ítem generado |
| `PATCH` | `/{contrato}/archivos/{archivo}` | Actualiza `titulo` y `descripcion` del archivo |
| `DELETE` | `/{contrato}/archivos/{archivo}` | Quitar archivo editable. No se puede quitar el último plano. |
| `POST` | `/{contrato}/tipos/{tipo}/autorizar` | Empresa cliente. Si el contrato queda `autorizado` o `requiere_cambios`, avisa a quien lo generó |
| `POST` | `/{contrato}/tipos/{tipo}/rechazar` | Body `motivo`. Mismo aviso al cerrar la decisión |
| `POST` | `/{contrato}/archivos/{archivo}/autorizar` | `alcance = plano` o `plano_concepto`. Mismo aviso al cerrar la decisión |
| `POST` | `/{contrato}/archivos/{archivo}/rechazar` | Body `motivo`. Mismo aviso al cerrar la decisión |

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
  "terminos": {
    "activo": true,
    "tiempo_entrega_activo": true,
    "inicio_autorizacion_activo": true,
    "planos_activo": true,
    "cambios_activo": true,
    "alcance_activo": true,
    "garantia_activo": false,
    "garantia_dias": null,
    "observaciones": []
  },
  "tipos": [
    {
      "id": 12,
      "nombre": "Marco",
      "clave_base": "mnt-190-20430",
      "cantidad": 6,
      "unidad_medida": "Pieza",
      "especificaciones_fabricacion": "Acero A36, soldadura continua",
      "especificaciones_control_calidad": "Verificar escuadra y recubrimiento"
    }
  ]
}
```

`proyecto_id` sale de la ruta (no va en el body). `uuid` opcional al crear (si falta, lo genera el API). `nombre` obligatorio y se capitaliza. `direccion`, `direccion_lat` y `direccion_lng` son la ubicación del contrato y no cambian la del proyecto. El plazo de entrega es solo `plazo_estimado`. Si los términos incluyen entrega, la cláusula usa esa fecha. `folio` lo asigna el API al crear (consecutivo por proyecto; etiqueta `CTR-001`). Preview: `GET …/contratos/next-folio`. `empresa_cliente_id` tiene que existir, ser distinta de la empresa de la ruta y preferible participante `aceptado` del proyecto. `id` opcional al editar: conserva el concepto y sus planos. `clave_base`: letras, números y guiones; no se repite entre tipos del mismo contrato. `cantidad` 1–9999, cantidad a fabricar. `unidad_medida` snapshot (códigos catálogo PPTOs, p. ej. `pza`; sin Title Case). Especificaciones opcionales, máx. 2000. `terminos` opcional (JSON del contrato; `null` si el interruptor está apagado). Los planos del concepto se suben después, con el id del concepto.

## Archivos

`multipart`. Plano o foto del contrato: campo `archivo` y `alcance` (`plano` o `foto`). Puede enviar `titulo` y `descripcion`. Plano del concepto: `archivo`, y también `titulo` y `descripcion`, en `…/tipos/{tipo}/archivos`.

PDF, JPG, PNG o WEBP. Máximo 10 MB.

## Respuesta

Listado: `proyecto_id` / proyecto breve, empresas, plazo, estado, conteos y avance. Terminadas = piezas registradas en producción.

Detalle: `uuid`, `descripcion`, `direccion`, `direccion_lat`, `direccion_lng`, tipos con autorización, cantidad, unidad, especificaciones y planos del concepto, más planos generales y fotos con URL. La ubicación del detalle es la del contrato. `proyecto_ref` incluye `fecha_inicio` y la ubicación del proyecto, que permanece aparte. Cada empresa del acuerdo (`empresa_genera`, `empresa_cliente`) incluye nombre, razón social, logo de la empresa, RFC, correo, teléfono, dirección y datos del representante.

La vista previa devuelve los conceptos con su cantidad, sin expandir piezas.

El avance del contrato cuenta las piezas terminadas registradas en producción. Por concepto, las terminadas siguen en 0 porque la pieza no se liga a un concepto.

## Producción

Prefijo: `proveedores/{proveedor}/proyectos/{proyecto}/produccion`

Controlador: `ProveedorProduccionController`. Mismas reglas de rol y participación aceptada.

| Método | Ruta | Acción |
|--------|------|--------|
| `GET` | `/` | Tablero: contratos visibles de esa empresa y hasta 50 piezas terminadas |
| `GET` | `/piezas` | Listado paginado (`per_page` máx. 50) |
| `POST` | `/piezas` | Registrar pieza. `multipart`: `contrato_id`, `foto`, `lat`, `lng` |
| `GET` | `/piezas/{pieza}` | Detalle de la pieza |

Se registra sobre un contrato visible de ese proyecto, en cualquier estado. La empresa de la ruta tiene que ser Genera o Cliente. La empresa cliente no ve el `borrador` ni registra piezas sobre él. El registro no exige `autorizado`. Si las piezas terminadas del contrato ya alcanzan la suma de cantidades de sus conceptos, el alta responde 422.

La foto es JPG, PNG o WEBP, máximo 10 MB. Se guarda en disco `public`, carpeta `control-calidad/produccion/{proyecto}/{pieza}`.

Si registra el fabricante y el contrato ya no es `borrador`, se avisa al gerente y al supervisor activos de la empresa cliente, en Gestión Plus, excepto el usuario que registró. El reporte va del fabricante al cliente que contrata. En un `borrador` no se avisa. El enlace abre `/pages/proveedor/proyectos/{proyectoId}?produccion=1&piezaId={piezaId}`. Tipo de aviso: `pieza-terminada`. El aviso lleva `proveedor_id` del cliente.
