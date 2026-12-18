<?php

namespace App\Http\Requests\Proyecto;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CancelarInvitacionProyectoRequest extends FormRequest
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
        $proveedorId = (int) ($this->route('proveedor')?->id ?? $this->route('proveedor') ?? 0);

        return [
            'proveedor_id' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where(fn ($q) => $q->where('id', '!=', $proveedorId)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proveedor_id.required' => 'Indica la empresa cuya invitación cancelar.',
            'proveedor_id.exists' => 'La empresa no existe o es la misma que opera.',
        ];
    }
}
