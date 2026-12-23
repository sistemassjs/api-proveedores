<?php

namespace App\Support;

use App\Models\ContratoPieza;
use App\Models\ContratoPiezaVersion;
use App\Models\Proveedor;

class ContratoPiezaPdf
{
    public function __construct(private readonly ProyectoBitacora $bitacora) {}

    /**
     * @return array<string, mixed>
     */
    public function datosActuales(ContratoPieza $contrato): array
    {
        $this->cargar($contrato);
        $contenido = $this->bitacora->contenido($contrato);
        $sello = null;

        if ($contrato->estado === ContratoPieza::ESTADO_AUTORIZADO) {
            $version = ContratoPiezaVersion::query()
                ->with(['usuario:id,name', 'empresa:id,nombre_comercial,razon_social'])
                ->where('contrato_pieza_id', $contrato->id)
                ->where('accion', 'contrato_aceptar')
                ->orderByDesc('version')
                ->first();

            if ($version) {
                $sello = $this->sello($version);
            }
        }

        return $this->documento($contrato, $contenido, $sello, null);
    }

    /**
     * @return array<string, mixed>
     */
    public function datosVersion(ContratoPieza $contrato, ContratoPiezaVersion $version): array
    {
        $this->cargar($contrato);
        $contenido = is_array($version->contenido) ? $version->contenido : [];
        $sello = $version->accion === 'contrato_aceptar' ? $this->sello($version) : null;

        return $this->documento($contrato, $contenido, $sello, (int) $version->version);
    }

    /**
     * @param  array<string, mixed>  $contenido
     * @param  array<string, mixed>|null  $sello
     * @return array<string, mixed>
     */
    private function documento(ContratoPieza $contrato, array $contenido, ?array $sello, ?int $version): array
    {
        $folio = (string) ($contenido['folio_etiqueta'] ?? $contrato->folioEtiqueta());

        return [
            'folio' => $folio,
            'version' => $version,
            'nombre' => (string) ($contenido['nombre'] ?? $contrato->nombre),
            'descripcion' => $contenido['descripcion'] ?? $contrato->descripcion,
            'direccion' => $contenido['direccion'] ?? $contrato->direccion,
            'plazo' => $this->fecha($contenido['plazo_estimado'] ?? $contrato->plazo_estimado?->format('Y-m-d')),
            'estado' => (string) ($contenido['estado'] ?? $contrato->estado),
            'estado_etiqueta' => $this->estadoEtiqueta((string) ($contenido['estado'] ?? $contrato->estado)),
            'proyecto' => (string) ($contenido['proyecto'] ?? $contrato->proyecto?->nombre ?? ''),
            'fecha_inicio' => $this->fecha($contrato->proyecto?->fecha_inicio?->format('Y-m-d')),
            'fecha_documento' => now()->locale('es')->translatedFormat('d \\d\\e F \\d\\e\\l Y'),
            'fabricante' => $this->empresa($contrato->empresaGenera, $contenido['empresa_genera'] ?? null),
            'cliente' => $this->empresa($contrato->empresaCliente, $contenido['empresa_cliente'] ?? null),
            'tipos' => is_array($contenido['tipos'] ?? null) ? $contenido['tipos'] : [],
            'archivos' => is_array($contenido['archivos'] ?? null) ? $contenido['archivos'] : [],
            'cantidad' => collect(is_array($contenido['tipos'] ?? null) ? $contenido['tipos'] : [])
                ->sum(fn ($tipo) => (int) ($tipo['cantidad'] ?? 0)),
            'terminos' => $this->terminos(
                is_array($contenido['terminos'] ?? null) ? $contenido['terminos'] : $contrato->terminos,
                $contenido['plazo_estimado'] ?? $contrato->plazo_estimado?->format('Y-m-d')
            ),
            'datos_partes' => is_array($contenido['datos_partes'] ?? null)
                ? $contenido['datos_partes']
                : (is_array($contrato->datos_partes) ? $contrato->datos_partes : []),
            'sello' => $sello,
            'generado_en' => now()->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sello(ContratoPiezaVersion $version): array
    {
        return [
            'version' => (int) $version->version,
            'usuario' => $version->usuario?->name,
            'empresa' => $version->empresa?->nombre_comercial ?: $version->empresa?->razon_social,
            'fecha' => $version->created_at?->format('d/m/Y H:i'),
        ];
    }

    private function cargar(ContratoPieza $contrato): void
    {
        $empresa = 'id,nombre_comercial,razon_social,logo,rfc,email,telefono_codigo_pais,telefono,direccion_empresa,ciudad,estado,contacto_nombre,contacto_cargo,contacto_telefono,contacto_correo';
        $contrato->unsetRelation('empresaGenera');
        $contrato->unsetRelation('empresaCliente');
        $contrato->load([
            'proyecto:id,nombre,estado,fecha_inicio,direccion_obra,direccion_obra_lat,direccion_obra_lng',
            'empresaGenera:'.$empresa,
            'empresaCliente:'.$empresa,
            'tipos.autorizadoPor:id,name',
            'tipos.archivos.autorizadoPor:id,name',
            'archivos.autorizadoPor:id,name',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function empresa(?Proveedor $empresa, mixed $nombreSnapshot): array
    {
        $comercial = trim((string) ($empresa?->nombre_comercial ?? ''));
        $razon = trim((string) ($empresa?->razon_social ?? ''));
        $nombre = is_string($nombreSnapshot) && trim($nombreSnapshot) !== ''
            ? trim($nombreSnapshot)
            : ($comercial !== '' ? $comercial : ($razon !== '' ? $razon : 'Empresa'));

        $telefono = trim(implode(' ', array_filter([
            $empresa?->telefono_codigo_pais,
            $empresa?->telefono,
        ])));
        $lugar = trim(implode(', ', array_filter([
            trim((string) ($empresa?->ciudad ?? '')),
            trim((string) ($empresa?->estado ?? '')),
        ])));

        $lineas = array_values(array_filter([
            trim((string) ($empresa?->rfc ?? '')),
            $razon !== '' && strcasecmp($razon, $nombre) !== 0 ? $razon : '',
            trim((string) ($empresa?->direccion_empresa ?? '')),
            $lugar,
            $telefono !== '' ? 'Tel. '.$telefono : '',
            trim((string) ($empresa?->email ?? '')),
        ]));

        $inicial = mb_strtoupper(mb_substr($nombre, 0, 1, 'UTF-8'), 'UTF-8');

        return [
            'nombre' => $nombre,
            'rfc' => $empresa?->rfc,
            'logo' => $this->logoBase64($empresa),
            'inicial' => $inicial !== '' ? $inicial : 'E',
            'lineas' => $lineas,
            'contacto_nombre' => trim((string) ($empresa?->contacto_nombre ?? '')),
            'contacto_cargo' => trim((string) ($empresa?->contacto_cargo ?? '')),
        ];
    }

    private function logoBase64(?Proveedor $empresa): string
    {
        if (! $empresa || empty($empresa->logo) || filter_var($empresa->logo, FILTER_VALIDATE_URL)) {
            return '';
        }

        $logo = ltrim((string) $empresa->logo, '/');
        if (str_starts_with($logo, 'storage/')) {
            $logo = substr($logo, strlen('storage/'));
        }

        $path = public_path('storage/'.$logo);
        if (! is_file($path) || ! is_readable($path)) {
            return '';
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($extension, ['png', 'gif', 'webp'], true) && ! extension_loaded('gd')) {
            return '';
        }

        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => '',
        };
        if ($mime === '') {
            return '';
        }

        $binario = file_get_contents($path);
        if ($binario === false || $binario === '') {
            return '';
        }

        return 'data:'.$mime.';base64,'.base64_encode($binario);
    }

    /**
     * @param  array<string, mixed>|null  $terminos
     * @return list<string>
     */
    private function terminos(?array $terminos, mixed $plazo): array
    {
        if (! is_array($terminos) || empty($terminos['activo'])) {
            return [];
        }

        $lineas = [];
        $fecha = $this->fecha($plazo);
        if (! empty($terminos['tiempo_entrega_activo'])) {
            $lineas[] = $fecha !== ''
                ? 'Tiempo de entrega: '.$fecha.'.'
                : 'Tiempo de entrega: según el plazo del contrato.';
        }
        if (! empty($terminos['inicio_autorizacion_activo'])) {
            $lineas[] = 'La fabricación inicia cuando la empresa cliente autoriza el contrato.';
        }
        if (! empty($terminos['planos_activo'])) {
            $lineas[] = 'Los planos de cada concepto forman parte del contrato y requieren autorización de la empresa cliente.';
        }
        if (! empty($terminos['especificaciones_activo'])) {
            $lineas[] = 'Las especificaciones de fabricación y de control de calidad forman parte del contrato.';
        }
        if (! empty($terminos['cambios_activo'])) {
            $lineas[] = 'Cualquier cambio de concepto, cantidad, plano o especificación requiere autorización.';
        }
        if (! empty($terminos['alcance_activo'])) {
            $lineas[] = 'El alcance se limita a los conceptos, cantidades y planos de este contrato.';
        }
        if (! empty($terminos['cantidad_activo'])) {
            $lineas[] = 'No se fabricarán más piezas que la cantidad contratada de cada concepto.';
        }
        if (! empty($terminos['produccion_activo'])) {
            $lineas[] = 'Cada pieza terminada se registra en producción con foto y queda ligada a este contrato.';
        }
        if (! empty($terminos['garantia_activo'])) {
            $dias = (int) ($terminos['garantia_dias'] ?? 0);
            $lineas[] = $dias > 0 ? 'Garantía: '.$dias.' días.' : 'Garantía.';
        }

        $observaciones = is_array($terminos['observaciones'] ?? null) ? $terminos['observaciones'] : [];
        foreach ($observaciones as $observacion) {
            $texto = trim((string) $observacion);
            if ($texto !== '') {
                $lineas[] = $texto;
            }
        }

        return $lineas;
    }

    private function fecha(mixed $valor): string
    {
        $raw = trim((string) $valor);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $raw, $partes) !== 1) {
            return '';
        }

        return $partes[3].'/'.$partes[2].'/'.$partes[1];
    }

    private function estadoEtiqueta(string $estado): string
    {
        return match ($estado) {
            ContratoPieza::ESTADO_BORRADOR => 'Borrador',
            ContratoPieza::ESTADO_ENVIADO => 'Enviado',
            ContratoPieza::ESTADO_AUTORIZADO => 'Autorizado',
            ContratoPieza::ESTADO_REQUIERE_CAMBIOS => 'Requiere cambios',
            ContratoPieza::ESTADO_COMPLETADO => 'Completado',
            default => $estado,
        };
    }
}
