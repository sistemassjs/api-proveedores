# Control de calidad — Front

Las pantallas viven en `app-proveedores` (hoy `contrato-pieza-proveedor/`; reubicar bajo proyectos).

Entrada canónica: menú **Proyectos** → detalle del proyecto → apartado **Contratos**.

Ruta prevista: `/pages/proveedor/proyectos/:proyectoId/contratos/`.

Shell (`AppStateService`): título **Contratos** (o nombre del proyecto como contexto). Subtítulos: **Listado**, **Nuevo contrato**, detalle.

Ver también [proyectos/front.md](../proyectos/front.md).

## Listado

Búsqueda y conteo. Botón **Nuevo contrato**. Generados/Recibidos siguen en la API; en la UI del listado no se muestran (el listado opera sobre generados).

Cada tarjeta: proyecto, la otra empresa, plazo, estado, una barra de piezas terminadas contra las solicitadas, y el conteo de tipos, piezas y planos. El vacío ofrece crear el primero.

Filtro de estados (pills tipo NexProv): **Todos**, **En proceso** (`enviado`), **Autorizado**, **Rechazado** (`requiere_cambios`), **Completado**. Escritorio: tabla con cabecera. Móvil: cards. El label largo de enviado en badge es «En proceso de autorización». `borrador` sigue en la lógica y sale en Todos, sin filtro propio. La búsqueda no se modifica.

La búsqueda va en la barra del listado. Botón de filtros avanzados: abre el mismo panel lateral que Presupuestos (overlay), con Desde/Hasta de plazo estimado (`ion-input type="date"`) y Aplicar/Limpiar. El botón ℹ️ del encabezado abre el tour `contratos-pieza-listado`.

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
2. **Datos** — cabecera con badge de cliente; plazo estimado (el proyecto es el de la ruta).
3. **Piezas** — listado de tipos (vacío al inicio). **Agregar tipo** abre un subpaso fuera del stepper para capturar nombre, clave, prefijo, piezas por kit, cantidad (kits 1…N) y anexos del tipo (planos/fotos). Al guardar vuelve al listado. Escritorio: tabla cebra compacta; columna Anexos con conteo + **Plano** (upload directo); **A fabricar** (−/+/input) y acciones editar/borrar al final del row; móvil: cards. Total a fabricar = `kits × piezas_por_kit`. El detalle de piezas generadas se muestra en Revisión (`POST .../vista-previa`).
4. **Anexos** — planos/fotos generales del contrato (además de los del tipo).
5. **Revisión** — preview completo (cliente, proyecto, plazo, tipos, piezas generadas, anexos). Aquí: **Guardar borrador** (`POST` o `PUT`) y **Enviar** (`POST .../enviar`). Enviar pide ≥1 plano. En edición, al guardar se regeneran piezas y se quitan planos de pieza.

## Detalle

Pantalla de detalle (Gestión `#006eff`) con scroll de página: **dos cards** separadas.

**Card cabecera:** izquierda `#N` + nombre + plazo en oración; derecha tres anillos (**tipos de pieza**, **piezas a fabricar**, % avance).

**Card panel:** tabs estilo Chrome (sin franja gris vacía) + contenido. Activa fundida con el cuerpo; inactivas con fondo propio. Badge de conteo en Anexos/Piezas.

**Acciones:** Editar / Enviar / Eliminar en el `app-sub-header` (iconos).

**Resumen:**
- Arriba: **fichas de empresa** (Genera y Cliente) con logo (o iniciales), razón social y contactos con icono (correo, teléfono, dirección, RFC).
- Abajo: avance por tipo (barras) + donut de avance total.

Móvil: apilado. ≥640: fichas en 2 columnas; barras + donut en fila. ≥1024: márgenes laterales 144px.

`empresa_genera` / `empresa_cliente` en el resource incluyen `logo`, `rfc`, `email`, `telefono`, `direccion_empresa`.

Anexos/Piezas: listados con scroll interno. Acciones de edición en el subheader si el generador puede editar. Cliente en `enviado`: autoriza/rechaza planos y tipos.

El botón ℹ️ del encabezado abre el tour `contratos-pieza-detalle`.

## Tutorial del detalle

Mismo mecanismo que el listado: Driver.js, `guideKey` en `app-sub-header`, pasos que se omiten si el elemento no está en pantalla (p. ej. acciones solo si se puede editar; avance por tipo solo si hay datos).

| Pieza | Ruta |
|-------|------|
| Clave | `contratos-pieza-detalle` |
| Pasos | `app-proveedores/src/app/@theme/constants/control-calidad-tutorials.config.ts` |
| Servicio | `app-proveedores/src/app/@core/services/control-calidad-tutorial.service.ts` |

Recorre cabecera, badges, pestañas, datos, empresas, avance general, avance por tipo y acciones de edición (sobre la pestaña Resumen).

Suscripciones con `takeUntil(destroy$)`. Carga del listado y del detalle con skeleton, sin spinner de página.
