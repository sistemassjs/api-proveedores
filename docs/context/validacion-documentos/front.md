# Validación de documentos — Front

App: `app-proveedores` (Gestión Plus).

## Documentos certificados (auth)

- Menú: **Documentos certificados** → `/pages/proveedor/documentos-certificados`
- Código: `src/app/pages/proveedor/galeria-archivos-proveedor/`
- Acceso: solo usuarios de la empresa (`GERENTE`, `SUPERVISOR`, `VENTAS`, `AUXILIAR`). Ellos gestionan el listado.
- UI de listado: subheader con atrás a Inicio, acción generar, searchbar, vistas detallada/mosaico y cards.
- Selector de PDF: zona de carga al estilo de la app (arrastrar o tocar).
- Acciones por documento: abrir consulta pública, descargar QR, eliminar.
- El sistema descarga el PNG (`QR` + `Certificado Gestión Plus`)

## Página pública (sin login)

- Front: `/public/documento/{token}`
- Código: `src/app/public/documento-publico/`
- Encabezado: **Documento certificado por Gestión Plus**
- Móvil: verificación arriba y PDF original debajo
- Escritorio: verificación al costado del PDF original
