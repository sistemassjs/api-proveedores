# Validación de documentos — Front

App: `app-proveedores` (Gestión Plus).

## Documentos certificados (auth)

- Menú: **Documentos certificados** → `/pages/proveedor/documentos-certificados`
- Código: `src/app/pages/proveedor/galeria-archivos-proveedor/`
- Acceso: solo usuarios de la empresa (`GERENTE`, `SUPERVISOR`, `VENTAS`, `AUXILIAR`). Ellos gestionan el listado.
- UI de listado: subheader con atrás a Inicio, acción generar, tutorial, searchbar, vistas detallada/mosaico y cards con miniatura del QR.
- Tutorial: `guideKey` `documentos-certificados-listado`. Pasos en `app-proveedores/src/app/@theme/constants/validacion-documentos-tutorials.config.ts`. Servicio: `validacion-documentos-tutorial.service.ts`.
- El alta del certificado es un modal: se nombra el archivo y se carga el PDF. En el detalle el nombre va al inicio de la ficha de datos; el lápiz abre un campo simple y Guardar lo confirma.
- El detalle muestra una ficha con nombre, estado, archivo PDF, fecha y folio.
- Escritorio: detalle al costado del listado. Móvil: detalle en modal.
- Selector de PDF: zona de carga al estilo de la app (arrastrar o tocar).
- Acciones por documento: abrir consulta pública, descargar QR, eliminar. En el detalle van en una sola fila, con icono. Eliminar y descargar el QR piden confirmación con el modal de la app (`ErrorModalService`).
- Tras generar, y al pulsar descargar, se pregunta si desea descargar el PNG (`QR` + `Certificado Gestión Plus`).

## Página pública (sin login)

- Front: `/public/documento/{token}`
- Código: `src/app/public/documento-publico/`
- Encabezado: **Documento certificado por Gestión Plus**
- Móvil: verificación arriba y PDF original debajo
- Escritorio: verificación al costado del PDF original
