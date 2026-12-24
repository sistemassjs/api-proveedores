<?php

namespace App\Support;

use App\Models\ArchivoContratoPieza;
use App\Models\ContratoPieza;
use App\Models\ContratoPiezaTipo;
use App\Models\ContratoPiezaVersion;
use App\Models\ProyectoAccion;

class ProyectoBitacora
{
    public function accion(
        int $proyectoId,
        ?int $empresaId,
        ?int $userId,
        string $accion,
        ?string $detalle = null,
        ?int $contratoId = null,
        ?int $piezaId = null
    ): void {
        ProyectoAccion::query()->create([
            'proyecto_id' => $proyectoId,
            'contrato_pieza_id' => $contratoId,
            'pieza_terminada_id' => $piezaId,
            'empresa_id' => $empresaId,
            'user_id' => $userId,
            'accion' => $accion,
            'detalle' => $detalle !== null && $detalle !== '' ? mb_substr($detalle, 0, 500) : null,
        ]);
    }

    public function conservarSiNueva(ContratoPieza $contrato, ?int $empresaId, ?int $userId): void
    {
        if ($contrato->versiones()->exists()) {
            return;
        }

        $this->version($contrato, 'version_inicial', $empresaId, $userId);
    }

    public function version(ContratoPieza $contrato, string $accion, ?int $empresaId, ?int $userId): ContratoPiezaVersion
    {
        $contrato->loadMissing([
            'proyecto:id,nombre',
            'tipos.autorizadoPor:id,name',
            'tipos.archivos.autorizadoPor:id,name',
            'archivos.autorizadoPor:id,name',
            'empresaGenera:id,nombre_comercial,razon_social',
            'empresaCliente:id,nombre_comercial,razon_social',
        ]);

        $siguiente = (int) $contrato->versiones()->max('version') + 1;

        return ContratoPiezaVersion::query()->create([
            'contrato_pieza_id' => $contrato->id,
            'version' => $siguiente,
            'accion' => $accion,
            'estado' => (string) $contrato->estado,
            'contenido' => $this->contenido($contrato),
            'empresa_id' => $empresaId,
            'user_id' => $userId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function contenido(ContratoPieza $contrato): array
    {
        return [
            'folio' => (int) $contrato->folio,
            'folio_etiqueta' => $contrato->folioEtiqueta(),
            'folio_interno_genera' => $contrato->folio_interno_genera,
            'folio_interno_cliente' => $contrato->folio_interno_cliente,
            'nombre' => $contrato->nombre,
            'descripcion' => $contrato->descripcion,
            'plazo_estimado' => $contrato->plazo_estimado?->format('Y-m-d'),
            'direccion' => $contrato->direccion,
            'direccion_lat' => $contrato->direccion_lat !== null ? (float) $contrato->direccion_lat : null,
            'direccion_lng' => $contrato->direccion_lng !== null ? (float) $contrato->direccion_lng : null,
            'terminos' => $contrato->terminos,
            'datos_partes' => $contrato->datos_partes,
            'estado' => $contrato->estado,
            'proyecto' => $contrato->proyecto?->nombre,
            'empresa_genera' => $contrato->empresaGenera?->nombre_comercial
                ?: $contrato->empresaGenera?->razon_social,
            'empresa_cliente' => $contrato->empresaCliente?->nombre_comercial
                ?: $contrato->empresaCliente?->razon_social,
            'tipos' => $contrato->tipos->map(fn (ContratoPiezaTipo $tipo) => [
                'id' => (int) $tipo->id,
                'nombre' => $tipo->nombre,
                'clave_base' => $tipo->clave_base,
                'cantidad' => (int) $tipo->cantidad,
                'unidad_medida' => $tipo->unidad_medida,
                'material' => $tipo->material,
                'especificaciones_fabricacion' => $tipo->especificaciones_fabricacion,
                'acabado' => $tipo->acabado,
                'caracteristicas_adicionales' => $tipo->caracteristicasAdicionales(),
                'especificaciones_control_calidad' => $tipo->especificaciones_control_calidad,
                'estado_autorizacion' => $tipo->estado_autorizacion,
                'autorizado_en' => $tipo->autorizado_en?->format('Y-m-d H:i:s'),
                'motivo_rechazo' => $tipo->motivo_rechazo,
                'autorizado_por' => $tipo->autorizadoPor?->name,
                'planos' => $tipo->archivos
                    ->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO)
                    ->values()
                    ->map(fn (ArchivoContratoPieza $archivo) => $this->archivo($archivo))
                    ->all(),
                'anexos' => $tipo->archivos
                    ->where('alcance', ArchivoContratoPieza::ALCANCE_ANEXO_CONCEPTO)
                    ->values()
                    ->map(fn (ArchivoContratoPieza $archivo) => $this->archivo($archivo))
                    ->all(),
            ])->values()->all(),
            'archivos' => $contrato->archivos
                ->whereIn('alcance', [
                    ArchivoContratoPieza::ALCANCE_PLANO,
                    ArchivoContratoPieza::ALCANCE_FOTO,
                ])
                ->values()
                ->map(fn (ArchivoContratoPieza $archivo) => $this->archivo($archivo))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function archivo(ArchivoContratoPieza $archivo): array
    {
        return [
            'id' => (int) $archivo->id,
            'alcance' => $archivo->alcance,
            'nombre' => $archivo->nombre,
            'titulo' => $archivo->titulo,
            'descripcion' => $archivo->descripcion,
            'estado_autorizacion' => $archivo->estado_autorizacion,
            'autorizado_en' => $archivo->autorizado_en?->format('Y-m-d H:i:s'),
            'motivo_rechazo' => $archivo->motivo_rechazo,
            'autorizado_por' => $archivo->autorizadoPor?->name,
        ];
    }
}
