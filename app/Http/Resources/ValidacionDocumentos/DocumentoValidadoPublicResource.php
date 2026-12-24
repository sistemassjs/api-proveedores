<?php

namespace App\Http\Resources\ValidacionDocumentos;

use App\Models\DocumentoValidado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentoValidadoPublicResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $valido = $this->estatus === DocumentoValidado::ESTATUS_VALIDO;

        return [
            'token' => $this->token,
            'titulo' => $this->titulo,
            'folio' => $this->folio,
            'tipo' => $this->tipo,
            'empresa_nombre' => $this->empresa_nombre,
            'destinatario' => $this->destinatario,
            'fecha_documento' => $this->fecha_documento?->format('Y-m-d'),
            'lugar' => $this->lugar,
            'estatus' => $this->estatus,
            'valido' => $valido,
            'sello' => $valido
                ? 'Documento certificado por Gestión Plus'
                : 'Este sello ya no es válido',
            'tiene_pdf' => filled($this->archivo_ruta),
            'archivo_nombre' => $this->archivo_nombre,
            'registrado_en' => $this->created_at?->toIso8601String(),
        ];
    }
}
