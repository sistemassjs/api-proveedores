# Validación de documentos — Overview

Dominio **aislado**. Certificado QR de PDFs armados fuera de la plataforma (p. ej. un presupuesto maquetado por la empresa). **No** es el módulo Presupuestos, cotización, solicitud de pago ni contrato de control de calidad.

## Propósito

El usuario de Gestión Plus carga un PDF en **Documentos certificados**. El sistema guarda el original asociado a su empresa, crea un enlace único y entrega una imagen PNG con el QR y la leyenda **Certificado Gestión Plus**. Quien escanea el QR abre la página pública, lee **Documento certificado por Gestión Plus** y ve el PDF original completo, sin el QR añadido después.

## Esta entrega

| Capacidad | Estado |
|-----------|--------|
| Documentos certificados en Gestión Plus | **Hecho** |
| Carga de PDF y generación del PNG con QR | **Hecho** |
| Página pública `/public/documento/{token}` con el PDF original | **Hecho** |
| Consulta pública `GET /public/documentos/{token}` y PDF | **Hecho** |

## Acceso

Solo usuarios de la empresa en Gestión Plus: `GERENTE`, `SUPERVISOR`, `VENTAS`, `AUXILIAR`. Ellos listan y gestionan los documentos (cargar, descargar QR, eliminar). La consulta del certificado por token es pública. API interna con `auth:sanctum`, roles de proveedor y `proveedor.access`.

## Qué NO es este dominio

| No mezclar con | Motivo |
|----------------|--------|
| Presupuestos | No genera el PDF del módulo ni usa su QR de versión web |
| Cotizaciones | Galería NexProv es otro archivo |
| Perfil público | Presentación de empresa, no sello de un documento |

## Docs del dominio

- [api.md](./api.md)
- [database.md](./database.md)
- [front.md](./front.md)
