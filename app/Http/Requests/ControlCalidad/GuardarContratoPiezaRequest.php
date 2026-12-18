<?php

namespace App\Http\Requests\ControlCalidad;

use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Services\ControlCalidad\ContratoPiezaGeneracionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarContratoPiezaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $proyectoRuta = $this->route('proyecto');
        if ($proyectoRuta) {
            $this->merge([
                'proyecto_id' => (int) ($proyectoRuta->id ?? $proyectoRuta),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $proveedorId = (int) ($this->route('proveedor')?->id ?? $this->route('proveedor') ?? 0);

        return [
            'proyecto_id' => [
                'required',
                'integer',
                Rule::exists('proyectos', 'id'),
            ],
            'empresa_cliente_id' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where(fn ($query) => $query->where('id', '!=', $proveedorId)),
                function (string $attribute, mixed $value, \Closure $fail) use ($proveedorId): void {
                    if ((int) $value === $proveedorId) {
                        $fail('La empresa cliente debe ser distinta de la empresa que genera el contrato.');
                    }
                },
            ],
            'plazo_estimado' => ['nullable', 'date'],
            'tipos' => ['required', 'array', 'min:1'],
            'tipos.*.nombre' => ['required', 'string', 'max:160'],
            'tipos.*.clave_base' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-]*$/'],
            'tipos.*.piezas_por_kit' => ['required', 'integer', 'min:1', 'max:99'],
            'tipos.*.prefijo_serie' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-]*$/'],
            'tipos.*.kits' => ['required', 'array', 'min:1'],
            'tipos.*.kits.*' => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ($this->input('tipos', []) as $indice => $tipo) {
                $kits = array_map('intval', $tipo['kits'] ?? []);
                if (count($kits) !== count(array_unique($kits))) {
                    $validator->errors()->add('tipos.'.$indice.'.kits', 'Los kits de un tipo no se repiten.');
                }
            }

            $mensaje = ContratoPiezaGeneracionService::validarSeries($this->input('tipos', []));
            if ($mensaje !== null) {
                $validator->errors()->add('tipos', $mensaje);
            }

            $clienteId = (int) $this->input('empresa_cliente_id');
            if ($clienteId > 0 && ! Proveedor::query()->whereKey($clienteId)->exists()) {
                $validator->errors()->add('empresa_cliente_id', 'La empresa cliente no está disponible.');
            }

            $proyectoId = (int) $this->input('proyecto_id');
            $proveedorRuta = (int) ($this->route('proveedor')?->id ?? $this->route('proveedor') ?? 0);
            if ($proyectoId > 0 && $proveedorRuta > 0) {
                $proyecto = Proyecto::query()->with('empresas')->find($proyectoId);
                if (! $proyecto) {
                    $validator->errors()->add('proyecto_id', 'El proyecto no existe.');
                } elseif (! $proyecto->empresas->contains(fn ($e) => (int) $e->proveedor_id === $proveedorRuta
                    && $e->estado === \App\Models\ProyectoEmpresa::ESTADO_ACEPTADO)
                    && (int) $proyecto->empresa_crea_id !== $proveedorRuta) {
                    $validator->errors()->add('proyecto_id', 'Tu empresa no participa en este proyecto.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proyecto_id.required' => 'El proyecto es obligatorio.',
            'proyecto_id.exists' => 'El proyecto no existe.',
            'empresa_cliente_id.required' => 'La empresa cliente es obligatoria.',
            'empresa_cliente_id.exists' => 'La empresa cliente no existe o es la misma que genera el contrato.',
            'tipos.required' => 'Agrega al menos un tipo de pieza.',
            'tipos.min' => 'Agrega al menos un tipo de pieza.',
            'tipos.*.nombre.required' => 'El nombre del tipo de pieza es obligatorio.',
            'tipos.*.clave_base.required' => 'La clave base es obligatoria.',
            'tipos.*.clave_base.regex' => 'La clave base solo admite letras, números y guiones.',
            'tipos.*.piezas_por_kit.max' => 'Un kit admite como máximo 99 piezas.',
            'tipos.*.prefijo_serie.required' => 'El prefijo de la serie es obligatorio.',
            'tipos.*.prefijo_serie.regex' => 'El prefijo de la serie solo admite letras, números y guiones.',
            'tipos.*.kits.required' => 'Indica al menos un kit.',
        ];
    }
}
