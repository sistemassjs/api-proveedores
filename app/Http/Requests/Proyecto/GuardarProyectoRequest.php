<?php

namespace App\Http\Requests\Proyecto;

use App\Models\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProyectoRequest extends FormRequest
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
        $proveedorId = (int) $this->route('proveedor')?->id;
        /** @var Proyecto|null $proyecto */
        $proyecto = $this->route('proyecto');
        $empresaCreaId = $proyecto
            ? (int) $proyecto->empresa_crea_id
            : $proveedorId;

        $folioUnique = Rule::unique(Proyecto::class, 'folio')
            ->where(fn ($q) => $q->where('empresa_crea_id', $empresaCreaId));
        $claveUnique = Rule::unique(Proyecto::class, 'clave')
            ->where(fn ($q) => $q->where('empresa_crea_id', $empresaCreaId));

        if ($proyecto) {
            $folioUnique = $folioUnique->ignore($proyecto->id);
            $claveUnique = $claveUnique->ignore($proyecto->id);
        }

        return [
            'nombre' => ['required', 'string', 'max:160'],
            'folio' => ['nullable', 'integer', 'min:1', 'max:999999', $folioUnique],
            'clave' => [
                'nullable',
                'string',
                'max:64',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/',
                $claveUnique,
            ],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'notas_internas' => ['nullable', 'string', 'max:5000'],
            'plazo_estimado' => ['nullable', 'date'],
            'fecha_inicio' => ['nullable', 'date'],
            'direccion_obra' => ['nullable', 'string', 'max:500'],
            'direccion_obra_lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:direccion_obra_lng'],
            'direccion_obra_lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:direccion_obra_lat'],
            'estado' => ['nullable', 'string', Rule::in(Proyecto::ESTADOS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del proyecto es obligatorio.',
            'nombre.max' => 'El nombre no puede superar 160 caracteres.',
            'folio.unique' => 'Ese folio ya está en uso en otro proyecto de tu empresa.',
            'folio.min' => 'El folio debe ser un número positivo.',
            'clave.unique' => 'Esa clave ya está en uso en otro proyecto de tu empresa.',
            'clave.regex' => 'La clave solo admite letras, números, punto, guion y guion bajo.',
            'estado.in' => 'El estado del proyecto no es válido.',
            'direccion_obra.max' => 'La dirección no puede superar 500 caracteres.',
            'direccion_obra_lat.between' => 'La latitud de la obra no es válida.',
            'direccion_obra_lat.required_with' => 'Indica la latitud y la longitud de la obra.',
            'direccion_obra_lng.between' => 'La longitud de la obra no es válida.',
            'direccion_obra_lng.required_with' => 'Indica la latitud y la longitud de la obra.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $clave = $this->input('clave');
        if (is_string($clave)) {
            $clave = trim($clave);
            $this->merge([
                'clave' => $clave === '' ? null : strtoupper($clave),
            ]);
        }

        foreach (['descripcion', 'notas_internas', 'direccion_obra'] as $campo) {
            $valor = $this->input($campo);
            if (is_string($valor) && trim($valor) === '') {
                $this->merge([$campo => null]);
            }
        }

        foreach (['direccion_obra_lat', 'direccion_obra_lng'] as $campo) {
            $valor = $this->input($campo);
            if ($valor === '' || $valor === null) {
                $this->merge([$campo => null]);
            }
        }
    }
}
