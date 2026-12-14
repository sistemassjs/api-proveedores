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
            'piezas_por_kit' => (int) $this->piezas_por_kit,
            'prefijo_serie' => $this->prefijo_serie,
            'kits' => $this->whenLoaded('piezas', function () {
                return $this->piezas->pluck('numero_kit')->unique()->values();
            }),
            'cantidad' => $this->whenLoaded('piezas', fn () => $this->piezas->count()),
            'estado_autorizacion' => $this->estado_autorizacion,
            'autorizado_en' => $this->autorizado_en?->format('Y-m-d H:i:s'),
            'motivo_rechazo' => $this->motivo_rechazo,
            'autorizado_por' => $this->whenLoaded('autorizadoPor', fn () => [
                'id' => $this->autorizadoPor?->id,
                'name' => $this->autorizadoPor?->name,
            ]),
            'piezas' => PiezaContratoResource::collection($this->whenLoaded('piezas')),
        ];
    }
}
