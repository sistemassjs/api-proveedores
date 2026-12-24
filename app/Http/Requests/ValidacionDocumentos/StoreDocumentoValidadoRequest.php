<?php

namespace App\Http\Requests\ValidacionDocumentos;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentoValidadoRequest extends FormRequest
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
            'archivo' => ['required', 'file', 'mimes:pdf', 'max:20480'],
            'titulo' => ['required', 'string', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'archivo.required' => 'Selecciona el archivo PDF.',
            'archivo.file' => 'El archivo no es válido.',
            'archivo.mimes' => 'El archivo debe ser un PDF.',
            'archivo.max' => 'El PDF no puede superar 20 MB.',
            'titulo.required' => 'Escribe el nombre del archivo certificado.',
            'titulo.max' => 'El nombre no puede superar 180 caracteres.',
        ];
    }
}
