# Control de calidad — Base de datos

Migración: `2026_12_12_144945_create_contratos_pieza_tables`. Especificaciones y planos del concepto: `2026_12_21_164012_add_especificaciones_y_planos_concepto_to_contratos`. Piezas terminadas: `2026_12_22_100547_create_piezas_terminadas_table`. Datos de las partes: `2026_12_23_102415_add_datos_partes_to_contratos_pieza_table`. Características de fabricación: `2026_12_23_125114_add_caracteristicas_fabricacion_to_contrato_pieza_tipos_table`. Folio interno por empresa: `2026_12_23_185330_add_folio_interno_to_contratos_pieza_table`.

## Models / tablas

| Model | Tabla | Rol |
|-------|-------|-----|
| `ContratoPieza` (API recurso **contratos**; rename de clase pendiente) | `contratos_pieza` | Contrato entre dos empresas, bajo un proyecto |
| `ContratoPiezaTipo` | `contrato_pieza_tipos` | Concepto (UI) capturado en el formulario y su autorización |
| `PiezaContrato` | `piezas_contrato` | Legacy. El contrato ya no genera un ítem por unidad; al editar se eliminan |
| `ArchivoContratoPieza` | `archivos_contrato_pieza` | Plano del contrato, foto, plano de un concepto o anexo de un concepto |
| `PiezaTerminada` | `piezas_terminadas` | Pieza terminada registrada en producción |
| `ContratoPiezaVersion` | `contrato_pieza_versiones` | Versión consultable del contrato |
| `ProyectoAccion` | `proyecto_acciones` | Acción de proyecto, contrato o pieza con usuario y empresa |

El historial de acciones del proyecto, el contrato y la pieza vive en `proyecto_acciones` (usuario, empresa, acción y detalle). Cada cambio relevante del contrato guarda una versión consultable en `contrato_pieza_versiones`, con el contenido de datos, conceptos, planos, términos y decisiones de ese momento. Cuando la empresa cliente acepta el contrato, la versión queda con la acción `contrato_aceptar` y funciona como sello de acuerdo. El aviso al enviar va al gerente y al supervisor de la empresa cliente. Al aceptar o rechazar, el aviso va a quien generó el contrato. Al modificar un contrato que el cliente ya ve, el aviso va a la otra empresa. El reporte de pieza terminada va del fabricante al cliente.

Contenedor: [proyectos/database.md](../proyectos/database.md).

## ContratoPieza

| Columna | Notas |
|---------|--------|
| `proyecto_id` | FK `proyectos`. **Obligatorio**. `restrictOnDelete` |
| `empresa_genera_id` | FK `proveedores`. Quien crea el contrato. `restrictOnDelete` |
| `uuid` | UUID único (se genera al crear) |
| `nombre` | Nombre con el que se identifica el contrato |
| `folio` | Consecutivo entero por `proyecto_id` (único compuesto). Etiqueta API `CTR-001` |
| `folio_interno_genera` | Folio interno opcional de la empresa fabricante, máx. 40. No sustituye `folio` |
| `folio_interno_cliente` | Folio interno opcional de la empresa cliente, máx. 40. No sustituye `folio` |
| `empresa_cliente_id` | FK `proveedores`. Otra empresa. `restrictOnDelete` |
| `descripcion` | Texto, nullable |
| `direccion` | Ubicación propia del contrato. Nullable, máx. 500. No modifica la del proyecto |
| `direccion_lat` | Nullable, decimal 10,7 |
| `direccion_lng` | Nullable, decimal 10,7 |
| `plazo_estimado` | Fecha, nullable. Es la única fecha de entrega |
| `terminos` | JSON nullable. Condiciones del contrato de fabricación, cada cláusula configurable |
| `datos_partes` | JSON nullable. Snapshot de cada empresa (`genera`, `cliente`) cuando elige o ingresa encargado, datos fiscales o cuentas |
| `estado` | `borrador` \| `enviado` \| `autorizado` \| `requiere_cambios` \| `completado` |
| `creado_por_user_id` | FK `users`, nullable |

La columna texto legacy `proyecto` se elimina tras backfill a `proyecto_id`.

Relaciones: `proyecto`, `empresaGenera`, `empresaCliente`, `creadoPor`, `tipos`, `archivos`, `piezasTerminadas`. `piezas` queda solo para datos legacy.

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
| `material` | Texto nullable, máx. 500. Material del concepto |
| `especificaciones_fabricacion` | Texto nullable. Especificaciones de fabricación del concepto |
| `acabado` | Texto nullable, máx. 500. Acabado del concepto |
| `caracteristicas_adicionales` | JSON nullable. Lista de `{nombre, valor}` con otras características de fabricación, máx. 8 |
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
| `contrato_pieza_tipo_id` | Nullable. Solo si `alcance = plano_concepto` o `anexo_concepto`. `cascadeOnDelete` |
| `alcance` | `plano` \| `foto` \| `plano_concepto` \| `anexo_concepto` \| `plano_pieza` (legacy) |
| `nombre` | Nombre original |
| `titulo` | Título visible del anexo. Si falta, se usa el nombre original |
| `descripcion` | Texto opcional del anexo |
| `ruta` | Disco `public`, carpeta `control-calidad/contratos/{id}` |
| `estado_autorizacion` | En `plano` y `plano_concepto`: `pendiente` \| `autorizado` \| `rechazado` |
| `autorizado_por_user_id` / `autorizado_en` / `motivo_rechazo` | En planos autorizables |

`foto` y `anexo_concepto` no se autorizan. Los planos del concepto (`plano_concepto`) son opcionales y se pueden quitar todos. Los `plano` generales quedan para contratos anteriores.

La URL pública sale de `PublicStorageUrl` en el resource. El modelo no expone la ruta como URL.

## PiezaTerminada

| Columna | Notas |
|---------|--------|
| `proyecto_id` | FK `proyectos`. `restrictOnDelete` |
| `contrato_pieza_id` | FK `contratos_pieza`. Pertenencia de la pieza. `restrictOnDelete` |
| `foto_nombre` | Nombre original |
| `foto_ruta` | Disco `public`, carpeta `control-calidad/produccion/{proyecto}/{pieza}` |
| `lat` / `lng` | Decimal 10,7. Ubicación del dispositivo al registrar |
| `registrado_por_user_id` | FK `users`, nullable. `nullOnDelete` |
| `empresa_registro_id` | FK `proveedores`. Empresa de la ruta al registrar. `restrictOnDelete` |

Índice `(proyecto_id, contrato_pieza_id)`. No hay concepto ni número de pieza. El alta se rechaza cuando las piezas terminadas del contrato ya igualan la suma de cantidades de sus conceptos. El registro no exige que el contrato esté `autorizado`. La fecha de registro es `created_at`.
