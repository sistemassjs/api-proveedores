<?php

namespace App\Http\Resources\ControlCalidad;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PiezaContratoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_kit' => (int) $this->numero_kit,
            'consecutivo' => (int) $this->consecutivo,
            'clave' => $this->clave,
            'serie' => $this->serie,
            'archivos' => ArchivoContratoPiezaResource::collection($this->whenLoaded('archivos')),
        ];
    }
}
