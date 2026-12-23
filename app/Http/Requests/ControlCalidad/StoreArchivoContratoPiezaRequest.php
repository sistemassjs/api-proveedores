<?php

namespace App\Http\Requests\ControlCalidad;

use App\Models\ArchivoContratoPieza;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreArchivoContratoPiezaRequest extends FormRequest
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
            'alcance' => ['required', 'string', Rule::in([
                ArchivoContratoPieza::ALCANCE_PLANO,
                ArchivoContratoPieza::ALCANCE_FOTO,
            ])],
            'archivo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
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
            'alcance.required' => 'Indica si el archivo es un plano o una foto.',
            'alcance.in' => 'El archivo del contrato debe ser un plano o una foto.',
            'archivo.required' => 'Selecciona un archivo.',
            'archivo.mimes' => 'El archivo debe ser PDF, JPG, PNG o WEBP.',
            'archivo.max' => 'El archivo no puede superar 10 MB.',
            'titulo.max' => 'El título admite como máximo 160 caracteres.',
            'descripcion.max' => 'La descripción admite como máximo 2000 caracteres.',
        ];
    }
}
