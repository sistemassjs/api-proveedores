<?php

namespace App\Http\Requests\ControlCalidad;

use Illuminate\Foundation\Http\FormRequest;

class RegistrarPiezaTerminadaRequest extends FormRequest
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
            'contrato_id' => ['required', 'integer'],
            'foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contrato_id.required' => 'Indica el contrato de la pieza.',
            'foto.required' => 'Sube la foto de la pieza terminada.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto no puede superar 10 MB.',
            'lat.required' => 'Indica la ubicación de la pieza.',
            'lng.required' => 'Indica la ubicación de la pieza.',
            'lat.between' => 'La latitud no es válida.',
            'lng.between' => 'La longitud no es válida.',
        ];
    }
}
