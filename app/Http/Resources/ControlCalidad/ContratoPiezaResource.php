<?php

namespace App\Http\Resources\ControlCalidad;

use App\Models\ArchivoContratoPieza;
use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContratoPiezaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'folio' => (int) $this->folio,
            'folio_etiqueta' => $this->folioEtiqueta(),
            'proyecto_id' => (int) $this->proyecto_id,
            // Compat listado: nombre del proyecto (antes era string en la columna).
            'proyecto' => $this->whenLoaded('proyecto', fn () => $this->proyecto?->nombre, $this->proyecto?->nombre),
            'proyecto_ref' => $this->whenLoaded('proyecto', function () {
                $ref = [
                    'id' => (int) $this->proyecto->id,
                    'nombre' => $this->proyecto->nombre,
                    'estado' => $this->proyecto->estado,
                ];
                $attrs = $this->proyecto->getAttributes();
                if (array_key_exists('fecha_inicio', $attrs)) {
                    $ref['fecha_inicio'] = $this->proyecto->fecha_inicio?->format('Y-m-d');
                }
                if (array_key_exists('direccion_obra', $attrs)) {
                    $ref['direccion_obra'] = $this->proyecto->direccion_obra;
                }
                if (array_key_exists('direccion_obra_lat', $attrs)) {
                    $ref['direccion_obra_lat'] = $this->proyecto->direccion_obra_lat !== null
                        ? (float) $this->proyecto->direccion_obra_lat
                        : null;
                }
                if (array_key_exists('direccion_obra_lng', $attrs)) {
                    $ref['direccion_obra_lng'] = $this->proyecto->direccion_obra_lng !== null
                        ? (float) $this->proyecto->direccion_obra_lng
                        : null;
                }

                return $ref;
            }),
            'descripcion' => $this->descripcion,
            'direccion' => $this->direccion,
            'direccion_lat' => $this->direccion_lat !== null ? (float) $this->direccion_lat : null,
            'direccion_lng' => $this->direccion_lng !== null ? (float) $this->direccion_lng : null,
            'plazo_estimado' => $this->plazo_estimado?->format('Y-m-d'),
            'terminos' => $this->terminos,
            'estado' => $this->estado,
            'empresa_genera' => $this->whenLoaded('empresaGenera', fn () => $this->empresaResumen($this->empresaGenera)),
            'empresa_cliente' => $this->whenLoaded('empresaCliente', fn () => $this->empresaResumen($this->empresaCliente)),
            'tipos_count' => $this->when(isset($this->tipos_count), (int) ($this->tipos_count ?? 0)),
            'cantidad_fabricar' => $this->when(
                isset($this->cantidad_fabricar) || $this->relationLoaded('tipos'),
                fn () => $this->relationLoaded('tipos')
                    ? (int) $this->tipos->sum('cantidad')
                    : (int) ($this->cantidad_fabricar ?? 0)
            ),
            'piezas_count' => $this->when(isset($this->piezas_count), (int) ($this->piezas_count ?? 0)),
            'planos_count' => $this->when(isset($this->planos_count), (int) ($this->planos_count ?? 0)),
            'avance' => $this->avance(),
            'tipos' => ContratoPiezaTipoResource::collection($this->whenLoaded('tipos')),
            'planos' => $this->whenLoaded('archivos', function () {
                return ArchivoContratoPiezaResource::collection(
                    $this->archivos->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO)->values()
                );
            }),
            'fotos' => $this->whenLoaded('archivos', function () {
                return ArchivoContratoPiezaResource::collection(
                    $this->archivos->where('alcance', ArchivoContratoPieza::ALCANCE_FOTO)->values()
                );
            }),
        ];
    }

    /**
     * @return array{
     *   id: int,
     *   nombre_comercial: ?string,
     *   razon_social: ?string,
     *   logo: ?string,
     *   rfc: ?string,
     *   email: ?string,
     *   telefono: ?string,
     *   direccion_empresa: ?string,
     *   contacto_nombre: ?string,
     *   contacto_cargo: ?string,
     *   contacto_telefono: ?string,
     *   contacto_correo: ?string
     * }
     */
    private function empresaResumen(mixed $empresa): array
    {
        $telefono = trim(implode(' ', array_filter([
            $empresa->telefono_codigo_pais ?? null,
            $empresa->telefono ?? null,
        ])));

        return [
            'id' => (int) $empresa->id,
            'nombre_comercial' => $empresa->nombre_comercial,
            'razon_social' => $empresa->razon_social,
            'logo' => PublicStorageUrl::companyLogo($empresa->logo),
            'rfc' => $empresa->rfc,
            'email' => $empresa->email,
            'telefono' => $telefono !== '' ? $telefono : null,
            'direccion_empresa' => $empresa->direccion_empresa,
            'contacto_nombre' => $empresa->contacto_nombre,
            'contacto_cargo' => $empresa->contacto_cargo,
            'contacto_telefono' => $empresa->contacto_telefono,
            'contacto_correo' => $empresa->contacto_correo,
        ];
    }
}
