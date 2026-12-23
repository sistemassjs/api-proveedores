<?php

namespace App\Http\Resources\ControlCalidad;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArchivoContratoPiezaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'alcance' => $this->alcance,
            'nombre' => $this->nombre,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'url' => PublicStorageUrl::make($this->ruta),
            'pieza_contrato_id' => $this->pieza_contrato_id,
            'contrato_pieza_tipo_id' => $this->contrato_pieza_tipo_id,
            'estado_autorizacion' => $this->estado_autorizacion,
            'autorizado_en' => $this->autorizado_en?->format('Y-m-d H:i:s'),
            'motivo_rechazo' => $this->motivo_rechazo,
            'autorizado_por' => $this->whenLoaded('autorizadoPor', fn () => [
                'id' => $this->autorizadoPor?->id,
                'name' => $this->autorizadoPor?->name,
            ]),
        ];
    }
}
