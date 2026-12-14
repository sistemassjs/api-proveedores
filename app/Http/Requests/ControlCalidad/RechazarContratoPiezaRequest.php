<?php

namespace App\Http\Requests\ControlCalidad;

use Illuminate\Foundation\Http\FormRequest;

class RechazarContratoPiezaRequest extends FormRequest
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
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo del rechazo es obligatorio.',
            'motivo.max' => 'El motivo admite como máximo 500 caracteres.',
        ];
    }
}
