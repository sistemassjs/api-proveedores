# Control de calidad — Front

Las pantallas viven en `app-proveedores/src/app/pages/proveedor/contrato-pieza-proveedor/`. El menú **Contratos** está en el sidebar para gerente y supervisor.

Ruta prevista: `/pages/proveedor/contratos-pieza/`.

Shell (`AppStateService`): título **Contratos**. Subtítulos: **Listado**, **Nuevo contrato**, y en el detalle el nombre del proyecto.

## Listado

Búsqueda y conteo. Botón **Nuevo contrato**. Generados/Recibidos siguen en la API; en la UI del listado no se muestran (el listado opera sobre generados).

Cada tarjeta: proyecto, la otra empresa, plazo, estado, una barra de piezas terminadas contra las solicitadas, y el conteo de tipos, piezas y planos. El vacío ofrece crear el primero.

Filtro de estados (pills tipo NexProv): **Todos**, **En proceso** (`enviado`), **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera. Móvil: cards. El label largo de enviado en badge es «En proceso de autorización». `borrador` sigue en la lógica y sale en Todos, sin filtro propio. La búsqueda no se modifica.

La búsqueda va en la barra del listado. Botón de filtros avanzados (rango de plazo estimado): **móvil** abre drawer modal; **escritorio** abre un rail en el margen derecho de la tabla. El panel usa la misma tipografía/card/controles del listado y un calendario (`ion-datetime`) para elegir el rango (1.er toque = inicio, 2.º = fin). El botón ℹ️ del encabezado abre el tour `contratos-pieza-listado`.

## Tutorial del listado

Mismo mecanismo que el resto de la app: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla.

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-listado` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre búsqueda, filtros avanzados, pestañas de estado, tarjeta, avance y el botón de nuevo contrato. No abre el panel ni el formulario.

## Formulario

Wizard de 5 pasos en **una sola card** que llena el alto restante (sin scroll de página; scroll interno solo en listados largos). Stepper arriba, pie con **Cancelar** + «Paso N de 5» y **Anterior** / **Continuar** (en Anexos: **Revisar**). El editor de tipo lleva **Cancelar** / **Guardar tipo** en el pie del panel.

1. **Empresa** — listado siempre visible; la seleccionada queda fija arriba del scroll. En edición se carga el listado de la plataforma y se fija la empresa del contrato. Infinite scroll paginado (`GET .../empresas?page&per_page&search`) y filtro search.
2. **Datos** — cabecera con badge de cliente; grid proyecto + plazo estimado.
3. **Piezas** — listado de tipos (vacío al inicio). **Agregar tipo** abre un subpaso fuera del stepper para capturar nombre, clave, prefijo, piezas por kit, cantidad (kits 1…N) y anexos del tipo (planos/fotos). Al guardar vuelve al listado. Escritorio: tabla cebra compacta; columna Anexos con conteo + **Plano** (upload directo); **A fabricar** (−/+/input) y acciones editar/borrar al final del row; móvil: cards. Total a fabricar = `kits × piezas_por_kit`. El detalle de piezas generadas se muestra en Revisión (`POST .../vista-previa`).
4. **Anexos** — planos/fotos generales del contrato (además de los del tipo).
5. **Revisión** — preview completo (cliente, proyecto, plazo, tipos, piezas generadas, anexos). Aquí: **Guardar borrador** (`POST` o `PUT`) y **Enviar** (`POST .../enviar`). Enviar pide ≥1 plano. En edición, al guardar se regeneran piezas y se quitan planos de pieza.

## Detalle

Presentación tipo panel NexProv adaptada a Gestión (`#006eff`): cabecera con icono + título, badges, y cards con título en mayúsculas. Responsive: móvil compacto (1 col); ≥768 datos+avance, planos/fotos y tipos en rejilla; escritorio aprovecha el ancho útil con márgenes laterales fijos (sin columna estrecha centrada).

- **Datos del contrato**: rejilla Genera / Cliente / Plazo / Estado.
- **Avance general**: cajas contratadas/terminadas/pendientes + barra de piezas fabricadas.
- **Avance por tipo**: barra y chips por kit.
- Planos y fotos en filas; planos con badge de autorización.
- Tipos con datos en rejilla y piezas por kit.
- Acciones de edición al pie (solo generador en borrador / requiere cambios).
- Cliente en `enviado`: autoriza o rechaza planos y tipos (rechazo con motivo).

El botón ℹ️ del encabezado abre el tour `contratos-pieza-detalle`.

## Tutorial del detalle

Mismo mecanismo que el listado: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla (p. ej. acciones solo si se puede editar).

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-detalle` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre cabecera, badges, datos, avance general, avance por tipo, planos, fotos, primer tipo y acciones de edición.

Suscripciones con `takeUntil(destroy$)`. Carga del listado y del detalle con skeleton, sin spinner de página.
