<?php

namespace App\Http\Requests\ControlCalidad;

use Illuminate\Foundation\Http\FormRequest;

class StoreArchivoTipoContratoRequest extends FormRequest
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
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'alcance' => ['nullable', 'string', 'in:plano_concepto,anexo_concepto'],
            'titulo' => ['nullable', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Selecciona un archivo.',
            'alcance.in' => 'El archivo del concepto debe ser un plano o un anexo.',
            'archivo.mimes' => 'El archivo debe ser PDF, JPG, PNG o WEBP.',
            'archivo.max' => 'El archivo no puede superar 10 MB.',
            'titulo.max' => 'El título admite como máximo 160 caracteres.',
            'descripcion.max' => 'La descripción admite como máximo 2000 caracteres.',
        ];
    }
}
