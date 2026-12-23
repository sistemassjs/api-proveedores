<?php

namespace App\Http\Requests\ControlCalidad;

use Illuminate\Foundation\Http\FormRequest;

class GuardarDatosParteContratoRequest extends FormRequest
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
            'usar_constancia' => ['required', 'boolean'],
            'usar_encargado' => ['required', 'boolean'],
            'usar_cuentas' => ['required', 'boolean'],
            'tarjeta_id' => ['nullable', 'integer'],
            'cuenta_ids' => ['nullable', 'array'],
            'cuenta_ids.*' => ['integer'],
            'encargado' => ['nullable', 'array'],
            'encargado.nombre' => ['nullable', 'string', 'max:150'],
            'encargado.cargo' => ['nullable', 'string', 'max:120'],
            'encargado.telefono' => ['nullable', 'string', 'max:40'],
            'encargado.correo' => ['nullable', 'string', 'max:150'],
            'fiscal' => ['nullable', 'array'],
            'fiscal.rfc' => ['nullable', 'string', 'max:13'],
            'fiscal.razon_social' => ['nullable', 'string', 'max:200'],
            'fiscal.regimen' => ['nullable', 'string', 'max:160'],
            'fiscal.direccion' => ['nullable', 'string', 'max:300'],
            'cuentas' => ['nullable', 'array', 'max:4'],
            'cuentas.*.banco' => ['nullable', 'string', 'max:120'],
            'cuentas.*.titular' => ['nullable', 'string', 'max:160'],
            'cuentas.*.clabe' => ['nullable', 'string', 'max:18'],
            'cuentas.*.cuenta' => ['nullable', 'string', 'max:30'],
            'cuentas.*.alias' => ['nullable', 'string', 'max:80'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'usar_constancia.required' => 'Indica si se usan los datos fiscales.',
            'usar_encargado.required' => 'Indica si se incluye al encargado.',
            'usar_cuentas.required' => 'Indica si se usan las cuentas bancarias.',
        ];
    }
}
