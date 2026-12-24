<?php

namespace App\Http\Requests\ValidacionDocumentos;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentoValidadoRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'titulo.required' => 'Escribe el nombre del archivo certificado.',
            'titulo.max' => 'El nombre no puede superar 180 caracteres.',
        ];
    }
}
