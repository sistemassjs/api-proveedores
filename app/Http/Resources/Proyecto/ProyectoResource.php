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
            'folio' => $this->folio !== null ? (int) $this->folio : null,
            'folio_etiqueta' => $this->folio !== null ? $this->folioEtiqueta() : null,
            'nombre' => $this->nombre,
            'clave' => $this->clave,
            'descripcion' => $this->descripcion,
            'notas_internas' => $this->notas_internas,
            'estado' => $this->estado,
            'plazo_estimado' => $this->plazo_estimado?->format('Y-m-d'),
            'fecha_inicio' => $this->fecha_inicio?->format('Y-m-d'),
            'direccion_obra' => $this->direccion_obra,
            'direccion_obra_lat' => $this->direccion_obra_lat !== null ? (float) $this->direccion_obra_lat : null,
            'direccion_obra_lng' => $this->direccion_obra_lng !== null ? (float) $this->direccion_obra_lng : null,
            'empresa_crea_id' => (int) $this->empresa_crea_id,
            'empresa_crea' => $this->whenLoaded('empresaCrea', fn () => [
                'id' => (int) $this->empresaCrea->id,
                'nombre_comercial' => $this->empresaCrea->nombre_comercial,
                'razon_social' => $this->empresaCrea->razon_social,
            ]),
            'empresas' => ProyectoEmpresaResource::collection($this->whenLoaded('empresas')),
            'contratos_count' => $this->when(isset($this->contratos_pieza_count), (int) ($this->contratos_pieza_count ?? 0)),
            'contratos_abiertos_count' => $this->when(
                isset($this->contratos_abiertos_count),
                (int) ($this->contratos_abiertos_count ?? 0)
            ),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
