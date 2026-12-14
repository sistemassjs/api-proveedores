<?php

namespace App\Http\Requests\ControlCalidad;

use App\Services\ControlCalidad\ContratoPiezaGeneracionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VistaPreviaContratoPiezaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipos.required' => 'Agrega al menos un tipo de pieza.',
            'tipos.*.nombre.required' => 'El nombre del tipo de pieza es obligatorio.',
            'tipos.*.clave_base.required' => 'La clave base es obligatoria.',
            'tipos.*.piezas_por_kit.max' => 'Un kit admite como máximo 99 piezas.',
            'tipos.*.prefijo_serie.required' => 'El prefijo de la serie es obligatorio.',
            'tipos.*.kits.required' => 'Indica al menos un kit.',
        ];
    }
}
