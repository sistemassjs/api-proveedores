<?php

namespace App\Http\Resources\ControlCalidad;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PiezaTerminadaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proyecto_id' => (int) $this->proyecto_id,
            'contrato_id' => (int) $this->contrato_pieza_id,
            'contrato' => $this->whenLoaded('contrato', fn () => [
                'id' => (int) $this->contrato->id,
                'nombre' => $this->contrato->nombre,
                'folio' => (int) $this->contrato->folio,
                'folio_etiqueta' => $this->contrato->folioEtiqueta(),
                'estado' => $this->contrato->estado,
            ]),
            'foto_nombre' => $this->foto_nombre,
            'foto_url' => PublicStorageUrl::make($this->foto_ruta),
            'lat' => (float) $this->lat,
            'lng' => (float) $this->lng,
            'registrado_en' => $this->created_at?->format('Y-m-d H:i:s'),
            'registrado_por' => $this->whenLoaded('registradoPor', fn () => [
                'id' => $this->registradoPor?->id,
                'name' => $this->registradoPor?->name,
            ]),
            'empresa_registro' => $this->whenLoaded('empresaRegistro', fn () => [
                'id' => $this->empresaRegistro?->id,
                'nombre' => $this->empresaRegistro?->nombre_comercial ?: $this->empresaRegistro?->razon_social,
            ]),
        ];
    }
}
