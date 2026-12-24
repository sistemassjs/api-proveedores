<?php

namespace App\Http\Resources\ValidacionDocumentos;

use App\Support\DocumentoValidadoQrPng;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentoValidadoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'token' => $this->token,
            'titulo' => $this->titulo,
            'folio' => $this->folio,
            'tipo' => $this->tipo,
            'empresa_nombre' => $this->empresa_nombre,
            'archivo_nombre' => $this->archivo_nombre,
            'tiene_pdf' => filled($this->archivo_ruta),
            'estatus' => $this->estatus,
            'url_consulta' => DocumentoValidadoQrPng::urlConsulta($this->resource),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
