<?php

namespace App\Http\Resources\Proyecto;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProyectoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'estado' => $this->estado,
            'plazo_estimado' => $this->plazo_estimado?->format('Y-m-d'),
            'empresa_crea_id' => (int) $this->empresa_crea_id,
            'empresa_crea' => $this->whenLoaded('empresaCrea', fn () => [
                'id' => (int) $this->empresaCrea->id,
                'nombre_comercial' => $this->empresaCrea->nombre_comercial,
                'razon_social' => $this->empresaCrea->razon_social,
            ]),
            'empresas' => ProyectoEmpresaResource::collection($this->whenLoaded('empresas')),
            'contratos_count' => $this->when(isset($this->contratos_pieza_count), (int) ($this->contratos_pieza_count ?? 0)),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
