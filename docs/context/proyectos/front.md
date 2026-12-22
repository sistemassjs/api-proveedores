# Proyectos — Front

Pantallas previstas en `app-proveedores` (feature `proyecto-proveedor/`).

Ruta: `/pages/proveedor/proyectos/`.

Menú **Proyectos** (gerente / supervisor). Entrada principal a contratos y producción.

## Listado

Cards/tabla: folio `PRY-###`, nombre, estado, conteo de contratos, empresas. Buscar por nombre/clave/folio. CTA Nuevo proyecto en el subheader (`subheader-icon-btn--add`). Botón ℹ️ → tour `proyectos-listado`. Carga con skeleton de KPIs y cards de proyecto.

## Formulario

Alta de proyecto (nombre, descripción, plazo). Folio y resto de datos maestros se completan en **Configuración**. Guardar también en el subheader. Botón ℹ️ → tour `proyectos-formulario`. Skeleton con la misma ficha de campos. Crear o salir con cambios pide confirmación; tras confirmar, loading de la acción. Los avisos de éxito o error se muestran en un modal de información.

## Detalle = espacio

Cabecera con nombre del proyecto (contexto visible solo aquí). Subheader sin back; breadcrumb clicable; acciones contextuales. En el teléfono las acciones y el tutorial van en una fila debajo del breadcrumb, para que la ruta use todo el ancho. Listado, alta y detalle usan fondo blanco. En el teléfono las pestañas del detalle quedan al pie de la pantalla. Botón ℹ️ según vista:

| Vista | `guideKey` |
|-------|------------|
| Empresas | `proyectos-empresas` |
| Producción | `proyectos-calidad` |
| Configuración | `proyectos-configuracion` |
| Contratos (listado) | `contratos-pieza-listado` |
| Contratos (formulario) | `contratos-pieza-formulario` |
| Contratos (detalle) | `contratos-pieza-detalle` |

Apartados:

| Apartado | MVP |
|----------|-----|
| Empresas | Participantes + invitaciones |
| Contratos | Listado + alta bajo este proyecto |
| Producción | En el menú del proyecto, junto a Control de calidad. Muestra el avance de contratos visibles y las piezas terminadas |
| Configuración | Datos generales del proyecto |
| Presupuestos | Placeholder |
| SPP | Placeholder |

### Configuración general

Primera opción del menú. Panel de formulario sin tabs ni card resumen. Controles compactos tipo presupuestos (labels arriba en gris tenue, icono + input). Folio muestra `folio_etiqueta` (PRY-###); el número se guarda en `folio`. Fechas con selector ion-datetime (popover) como en info general de ppts. Descripción/notas con auto-crecimiento y contador. Estado del formulario oculto por ahora (se conserva el valor al guardar). Guardar en el subheader.

Campos: folio (`PRY-###` auto o manual), clave, nombre, descripción, fecha inicio, plazo, dirección de obra, estado, notas internas.

La ubicación de la obra se elige en el mapa de Configuración: al marcar o arrastrar el punto se completa la dirección, y también se puede usar la ubicación del dispositivo con el botón correspondiente. La rueda y el desplazamiento de un dedo mueven la página; el mapa se acerca con + y −, y en el teléfono se mueve con dos dedos. Si se corrige el texto a mano, el punto del mapa se suelta. Las coordenadas (`direccion_obra_lat`, `direccion_obra_lng`) se guardan con la dirección. El mapa es Leaflet con teselas de OpenStreetMap y una altura fija para que se vea el plano. Si el mapa no carga, la dirección se puede escribir igual. El formulario del contrato también permite marcar esa ubicación en el mapa; al guardar el contrato se actualiza el proyecto. El detalle del contrato la muestra en lectura, con el mapa más bajo que en el formulario.

Editable si participación `aceptado` (o creadora). `PUT …/proyectos/{id}`.

Cada vista del hub (empresas, contratos, producción, configuración, alta/detalle de contrato) usa un skeleton con la silueta de esa pantalla. Acciones (invitar, contestar, guardar configuración, folio siguiente) piden confirmación y, tras confirmar, muestran loading. Los avisos de éxito, error o validación se muestran en un modal de información.

Invitar empresa (modal → `empresas-para-invitar` + `invitar`). El gerente o supervisor de la empresa invitada recibe push; al abrirlo cambia a esa empresa y entra al detalle del proyecto. Apartado Empresas: fichas compactas como las del contrato: rol, nombre, razón social y representante; iniciales si no hay logo. El logo va en los datos de la empresa, junto con correo, teléfono, dirección y RFC, sin repetir esas etiquetas. Correo, teléfono y RFC van en dos columnas cuando la ficha es ancha; el logo y la dirección ocupan el ancho completo. Pendientes (cancelar); reinvitar rechazadas. Banner si la empresa activa tiene invitación pendiente.

Salir = volver al listado o menú (sin modo sticky global).

## Tutoriales

Driver.js, `guideKey` en `app-sub-header`, **un paso por elemento / acción**; omitidos si no están visibles.

| Clave | Alcance |
|-------|---------|
| `proyectos-listado` | búsqueda, filtros, KPIs, card, + |
| `proyectos-formulario` | campos alta + cancelar/guardar |
| `proyectos-empresas` | menú, invitar, fichas, pendientes |
| `proyectos-calidad` | avance, registrar pieza, piezas terminadas y control de calidad |
| `proyectos-configuracion` | folio, clave, obra, estado, notas, guardar |
| `contratos-pieza-*` | ver [control-calidad/front.md](../control-calidad/front.md) |

| Pieza | Ruta |
|-------|------|
| Claves / pasos | `app-proveedores/src/app/@theme/constants/proyectos-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/proyecto-tutorial.service.ts` |

## Contratos

Listado, alta, edición y detalle **embebidos** en el detalle del proyecto. Rutas legacy redirigen al hub.

Detalle en [control-calidad/front.md](../control-calidad/front.md).
