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

    protected function prepareForValidation(): void
    {
        $tipos = $this->input('tipos');
        if (! is_array($tipos)) {
            return;
        }

        $tipos = array_map(function ($tipo) {
            if (! is_array($tipo)) {
                return $tipo;
            }
            if (isset($tipo['nombre'])) {
                $tipo['nombre'] = $this->capitalizar((string) $tipo['nombre']);
            }
            if (isset($tipo['unidad_medida'])) {
                $tipo['unidad_medida'] = $this->capitalizar((string) $tipo['unidad_medida']);
            }

            return $tipo;
        }, $tipos);

        $this->merge(['tipos' => $tipos]);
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
            'tipos.*.cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'tipos.*.unidad_medida' => ['required', 'string', 'max:40'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $claves = [];
            foreach ($this->input('tipos', []) as $indice => $tipo) {
                $clave = strtolower(trim((string) ($tipo['clave_base'] ?? '')));
                if ($clave !== '' && isset($claves[$clave])) {
                    $validator->errors()->add(
                        'tipos.'.$indice.'.clave_base',
                        'La clave base no se puede repetir en el mismo contrato.'
                    );
                }
                $claves[$clave] = true;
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
            'tipos.*.cantidad.required' => 'La cantidad es obligatoria.',
            'tipos.*.unidad_medida.required' => 'La unidad de medida es obligatoria.',
        ];
    }

    private function capitalizar(string $value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if ($value === '') {
            return '';
        }

        if (function_exists('mb_convert_case')) {
            return mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return ucwords(strtolower($value));
    }
}
