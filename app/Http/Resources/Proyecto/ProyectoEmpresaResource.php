<?php

namespace App\Http\Resources\Proyecto;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProyectoEmpresaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'proyecto_id' => (int) $this->proyecto_id,
            'proveedor_id' => (int) $this->proveedor_id,
            'estado' => $this->estado,
            'contratos_abiertos' => $this->when(
                isset($this->contratos_abiertos),
                (int) ($this->contratos_abiertos ?? 0)
            ),
            'invitado_en' => $this->invitado_en?->format('Y-m-d H:i:s'),
            'respondido_en' => $this->respondido_en?->format('Y-m-d H:i:s'),
            'proveedor' => $this->whenLoaded('proveedor', fn () => [
                'id' => (int) $this->proveedor->id,
                'nombre_comercial' => $this->proveedor->nombre_comercial,
                'razon_social' => $this->proveedor->razon_social,
                'logo' => PublicStorageUrl::companyLogo($this->proveedor->logo),
                'rfc' => $this->proveedor->rfc,
                'email' => $this->proveedor->email,
                'telefono' => $this->proveedor->telefono,
                'direccion_empresa' => $this->proveedor->direccion_empresa,
                'contacto_nombre' => $this->proveedor->contacto_nombre,
                'contacto_cargo' => $this->proveedor->contacto_cargo,
                'contacto_telefono' => $this->proveedor->contacto_telefono,
                'contacto_correo' => $this->proveedor->contacto_correo,
            ]),
        ];
    }
}
