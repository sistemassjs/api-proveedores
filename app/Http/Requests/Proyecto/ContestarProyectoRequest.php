<?php

namespace App\Http\Requests\Proyecto;

use Illuminate\Foundation\Http\FormRequest;

class ContestarProyectoRequest extends FormRequest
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
            'aceptar' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'aceptar.required' => 'Indica si aceptas o rechazas la invitación.',
            'aceptar.boolean' => 'El valor de aceptar debe ser verdadero o falso.',
        ];
    }
}
