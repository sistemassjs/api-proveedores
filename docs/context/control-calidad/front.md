# Control de calidad — Front

Las pantallas viven en `app-proveedores/src/app/pages/proveedor/contrato-pieza-proveedor/`. El menú **Contratos** está en el sidebar para gerente y supervisor.

Ruta prevista: `/pages/proveedor/contratos-pieza/`.

Shell (`AppStateService`): título **Contratos**. Subtítulos: **Listado**, **Nuevo contrato**, y en el detalle el nombre del proyecto.

## Listado

Búsqueda y conteo. Botón **Nuevo contrato**. Generados/Recibidos siguen en la API; en la UI del listado no se muestran (el listado opera sobre generados).

Cada tarjeta: proyecto, la otra empresa, plazo, estado, una barra de piezas terminadas contra las solicitadas, y el conteo de tipos, piezas y planos. El vacío ofrece crear el primero.

Filtro de estados (pills tipo NexProv): **Todos**, **En proceso** (`enviado`), **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera. Móvil: cards. El label largo de enviado en badge es «En proceso de autorización». `borrador` sigue en la lógica y sale en Todos, sin filtro propio. La búsqueda no se modifica.

La búsqueda va en la barra del listado, con el botón de filtros avanzados (plazo desde / hasta). El botón ℹ️ del encabezado abre el tour `contratos-pieza-listado`.

## Tutorial del listado

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla.

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-listado` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre búsqueda, filtros avanzados, pestañas de estado, tarjeta, avance y el botón de nuevo contrato. No abre el panel ni el formulario.

## Formulario

- Proyecto.
- Empresa cliente: `GET .../contratos-pieza/empresas?search=`.
- Plazo estimado, opcional.
- Tipos repetibles: nombre, clave base, piezas por kit, prefijo de serie y kits.
- Vista previa con `POST .../vista-previa` antes de guardar, para mostrar clave y serie por kit.
- En cada pieza de esa lista, planos opcionales (después de guardar, con el id de la pieza).
- Planos del contrato y fotos opcionales.

Acciones: **Guardar borrador** (`POST` o `PUT`) y **Enviar** (`POST .../enviar`). Enviar pide piezas generadas y al menos un plano.

## Detalle

- Proyecto, las dos empresas, plazo y estado.
- Avance por tipo y por paquete (kit): contratadas, terminadas, pendientes.
- Planos y fotos. En cada plano, autorización con usuario, fecha y hora.
- Piezas agrupadas por tipo y por kit.
- Si está en borrador o requiere cambios, quien lo generó edita, adjunta o envía.
- Si está enviado, la empresa cliente autoriza o rechaza cada plano y cada tipo. El rechazo pide motivo.

Móvil primero. En el teléfono las piezas van en tarjetas. Desde 768 px el listado usa cuadrícula.

Suscripciones con `takeUntil(destroy$)`. Carga del listado y del detalle con skeleton, sin spinner de página.
