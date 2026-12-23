<?php

namespace App\Http\Resources\ControlCalidad;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContratoPiezaTipoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'orden' => (int) $this->orden,
            'nombre' => $this->nombre,
            'clave_base' => $this->clave_base,
            'cantidad' => (int) $this->cantidad,
            'unidad_medida' => $this->unidad_medida,
            'material' => $this->material,
            'especificaciones_fabricacion' => $this->especificaciones_fabricacion,
            'acabado' => $this->acabado,
            'caracteristicas_adicionales' => $this->caracteristicasAdicionales(),
            'especificaciones_control_calidad' => $this->especificaciones_control_calidad,
            'estado_autorizacion' => $this->estado_autorizacion,
            'autorizado_en' => $this->autorizado_en?->format('Y-m-d H:i:s'),
            'motivo_rechazo' => $this->motivo_rechazo,
            'autorizado_por' => $this->whenLoaded('autorizadoPor', fn () => [
                'id' => $this->autorizadoPor?->id,
                'name' => $this->autorizadoPor?->name,
            ]),
            'planos' => ArchivoContratoPiezaResource::collection($this->whenLoaded('archivos', function () {
                return $this->archivos
                    ->where('alcance', \App\Models\ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO)
                    ->values();
            })),
            'anexos' => ArchivoContratoPiezaResource::collection($this->whenLoaded('archivos', function () {
                return $this->archivos
                    ->where('alcance', \App\Models\ArchivoContratoPieza::ALCANCE_ANEXO_CONCEPTO)
                    ->values();
            })),
        ];
    }
}
