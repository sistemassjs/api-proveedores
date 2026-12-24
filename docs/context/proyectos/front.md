# Proyectos — Front

Pantallas previstas en `app-proveedores` (feature `proyecto-proveedor/`).

Ruta del listado: `/pages/proveedor/proyectos/`.

Cada apartado del proyecto tiene su propia ruta:

| Apartado | Ruta |
|----------|------|
| Configuración | `/pages/proveedor/proyectos/{id}/configuracion` |
| Empresas | `/pages/proveedor/proyectos/{id}/empresas` |
| Contratos | `/pages/proveedor/proyectos/{id}/contratos` |
| Contrato | `/pages/proveedor/proyectos/{id}/contratos/{id_contrato}` |
| Producción | `/pages/proveedor/proyectos/{id}/produccion` |
| Control de calidad | `/pages/proveedor/proyectos/{id}/control-de-calidad` |

`/pages/proveedor/proyectos/{id}` redirige a Contratos.

Menú **Proyectos** (gerente / supervisor). Entrada principal a contratos y producción.

## Listado

Cards/tabla: folio `PRY-###`, nombre, empresa involucrada (una o más), estado, conteo de contratos y fecha de inicio. Buscar por nombre/clave/folio. El listado solo muestra proyectos activos. La empresa creadora puede dar de baja desde la tarjeta o desde el subheader de Configuración; si hay un contrato abierto, la confirmación lo advierte. Tras la baja el proyecto deja de aparecer. CTA Nuevo proyecto en el subheader (`subheader-icon-btn--add`). El atrás del listado vuelve a Inicio. Botón ℹ️ → tour `proyectos-listado`. Carga con skeleton de KPIs y cards de proyecto.

## Formulario

Alta de proyecto con los mismos datos de Configuración: folio, clave, nombre, descripción, fecha de inicio, ubicación con mapa y notas. La fecha de inicio es del proyecto y es distinta de las fechas del contrato. El alta no pide plazo. En escritorio el formulario va en dos columnas; en el teléfono los campos se apilan. El mapa, el buscador de dirección y la dirección seleccionada se ven como un solo control. Guardar también en el subheader. Botón ℹ️ → tour `proyectos-formulario`. Skeleton con la misma ficha de campos. Crear o salir con cambios pide confirmación; tras confirmar, loading de la acción. Los avisos de éxito, error o validación usan el modal de información de la app: centrado, con icono, título, mensaje y el botón correspondiente.

## Detalle = espacio

Cabecera con nombre del proyecto (contexto visible solo aquí). En escritorio el subheader no lleva back: el breadcrumb muestra `Proyectos › #id Nombre`. Proyectos vuelve al listado. El nombre del proyecto abre su Configuración; si ya estás en Configuración, ese tramo es la vista actual. Los apartados se cambian con el menú del proyecto. Las acciones contextuales quedan a la derecha. En el teléfono el subheader del detalle muestra el botón atrás, los botones de acción y el tutorial. En Configuración, Empresas, Contratos, Producción y Control de calidad, las vistas de la barra inferior, el atrás vuelve al listado de proyectos. Del alta del contrato vuelve a Contratos; de la edición vuelve al detalle; del detalle del contrato vuelve a Contratos; de una pieza o del registro de pieza vuelve a Producción. La navegación entre apartados del proyecto son las pestañas del pie, por encima del borde inferior y del área segura. Listado, alta y detalle usan fondo blanco. Botón ℹ️ según vista:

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
| Empresas | Participantes, invitaciones, reenvío y baja de empresas |
| Contratos | Listado + alta bajo este proyecto |
| Producción | En el menú del proyecto, junto a Control de calidad. Muestra el avance de contratos visibles y las piezas terminadas |
| Configuración | Datos generales del proyecto |
| Presupuestos | Placeholder |
| SPP | Placeholder |

### Configuración general

Primera opción del menú. Panel de formulario sin tabs ni card resumen. Controles compactos tipo presupuestos (labels arriba en gris tenue, icono + input). Folio muestra `folio_etiqueta` (PRY-###); el número se guarda en `folio`. Fechas con selector ion-datetime (popover) como en info general de ppts. Descripción/notas con auto-crecimiento y contador. Estado del formulario oculto por ahora (se conserva el valor al guardar). Guardar en el subheader.

Campos: folio (`PRY-###` auto o manual), clave, nombre, descripción, fecha de inicio, dirección de obra, estado, notas internas. No se indica plazo. En escritorio el formulario va en dos columnas; en el teléfono se apila. Guardar y dar de baja están en el subheader. Configuración no lista empresas ni el historial de cambios.

La ubicación de la obra se elige en el alta y en Configuración: hay un buscador simple, se puede marcar o arrastrar el punto y la dirección se completa sola; también se puede usar la ubicación del dispositivo. El mapa y la dirección seleccionada forman un solo control. La rueda y el desplazamiento de un dedo mueven la página; el mapa se acerca con + y −, y en el teléfono se mueve con dos dedos. Si se corrige el texto a mano, el punto del mapa se suelta. Las coordenadas (`direccion_obra_lat`, `direccion_obra_lng`) se guardan con la dirección. El mapa es Leaflet con teselas de OpenStreetMap y una altura fija para que se vea el plano. Si el mapa no carga, la dirección se puede escribir igual. El contrato tiene su propia ubicación y su propio mapa. Guardar el contrato no cambia la ubicación del proyecto. El detalle del contrato muestra la ubicación del contrato en lectura, con el mapa más bajo que en el formulario.

Editable si participación `aceptado` (o creadora). `PUT …/proyectos/{id}`.

Cada vista del hub (empresas, contratos, producción, configuración, alta/detalle de contrato) usa un skeleton con la silueta de esa pantalla. Acciones (invitar, contestar, guardar configuración, folio siguiente) piden confirmación y, tras confirmar, muestran loading. Las confirmaciones usan el modal estándar de la app, con icono, título en mayúsculas, la pregunta y los botones Cancelar y la acción. Los avisos de éxito, error o validación usan el modal de información, con el botón Aceptar.

Agregar empresa (modal → `empresas-para-invitar` + `invitar`). El gerente o supervisor de la empresa invitada recibe push; al abrirlo cambia a esa empresa y entra al detalle del proyecto. Cuando la invitada acepta o rechaza, gerente y supervisor de las empresas que ya participan reciben el aviso y, al abrirlo, entran al mismo detalle. Apartado Empresas: fichas compactas como las del contrato: rol, nombre, razón social y representante; iniciales si no hay logo. El logo va debajo del nombre y del representante, a la izquierda, con esquinas redondeadas. Debajo quedan correo, teléfono, dirección y RFC, sin repetir esas etiquetas. Correo, teléfono y RFC van en dos columnas cuando la ficha es ancha; la dirección ocupa el ancho completo. Se puede quitar una empresa aceptada o rechazada, salvo la creadora y la empresa con la que se opera. Las pendientes se pueden reenviar o cancelar. Las rechazadas se pueden reinvitar. Si la empresa tiene un contrato abierto, la confirmación lo advierte. Banner si la empresa activa tiene invitación pendiente.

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

Listado, alta, edición y detalle viven en rutas propias bajo `/pages/proveedor/proyectos/{id}/contratos`. El menú del proyecto se mantiene en esas vistas.

Detalle en [control-calidad/front.md](../control-calidad/front.md).
