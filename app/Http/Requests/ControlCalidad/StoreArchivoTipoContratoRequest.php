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
            'archivo' => ['required', 'file', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Selecciona un archivo.',
            'archivo.file' => 'El archivo no es válido.',
            'archivo.max' => 'El archivo no puede superar 10 MB.',
        ];
    }
}
