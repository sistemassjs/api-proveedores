<?php

namespace App\Http\Requests\ControlCalidad;

use App\Models\Proyecto;
use App\Models\Proveedor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GuardarContratoPiezaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $proyectoRuta = $this->route('proyecto');
        if ($proyectoRuta) {
            $this->merge([
                'proyecto_id' => (int) ($proyectoRuta->id ?? $proyectoRuta),
            ]);
        }

        if ($this->filled('nombre')) {
            $this->merge([
                'nombre' => $this->capitalizar((string) $this->input('nombre')),
            ]);
        }

        if ($this->exists('folio_interno')) {
            $folioInterno = trim((string) $this->input('folio_interno'));
            $this->merge([
                'folio_interno' => $folioInterno !== '' ? $folioInterno : null,
            ]);
        }

        if ($this->filled('direccion')) {
            $this->merge([
                'direccion' => trim((string) $this->input('direccion')),
            ]);
        }

        if ($this->filled('descripcion')) {
            $this->merge([
                'descripcion' => $this->capitalizar((string) $this->input('descripcion')),
            ]);
        }

        $tipos = $this->input('tipos');
        if (is_array($tipos)) {
            $tipos = array_map(function ($tipo) {
                if (! is_array($tipo)) {
                    return $tipo;
                }
                if (isset($tipo['nombre'])) {
                    $tipo['nombre'] = $this->capitalizar((string) $tipo['nombre']);
                }
                if (isset($tipo['clave_base'])) {
                    $tipo['clave_base'] = trim((string) $tipo['clave_base']);
                }
                // unidad_medida: catálogo PPTOs (pza, m2…); no Title Case
                if (array_key_exists('material', $tipo)) {
                    $tipo['material'] = $this->textoLibre($tipo['material']);
                }
                if (array_key_exists('especificaciones_fabricacion', $tipo)) {
                    $tipo['especificaciones_fabricacion'] = $this->textoLibre($tipo['especificaciones_fabricacion']);
                }
                if (array_key_exists('acabado', $tipo)) {
                    $tipo['acabado'] = $this->textoLibre($tipo['acabado']);
                }
                if (array_key_exists('caracteristicas_adicionales', $tipo) && is_array($tipo['caracteristicas_adicionales'])) {
                    $tipo['caracteristicas_adicionales'] = array_map(function ($item) {
                        if (! is_array($item)) {
                            return $item;
                        }
                        if (array_key_exists('nombre', $item)) {
                            $item['nombre'] = $this->textoLibre($item['nombre']);
                        }
                        if (array_key_exists('valor', $item)) {
                            $item['valor'] = $this->textoLibre($item['valor']);
                        }

                        return $item;
                    }, $tipo['caracteristicas_adicionales']);
                }
                if (array_key_exists('especificaciones_control_calidad', $tipo)) {
                    $tipo['especificaciones_control_calidad'] = $this->textoLibre($tipo['especificaciones_control_calidad']);
                }

                return $tipo;
            }, $tipos);
            $this->merge(['tipos' => $tipos]);
        }

        $terminos = $this->input('terminos');
        if (is_array($terminos) && isset($terminos['observaciones']) && is_array($terminos['observaciones'])) {
            $terminos['observaciones'] = array_map(
                fn ($texto) => $this->capitalizar((string) $texto),
                $terminos['observaciones']
            );
            $this->merge(['terminos' => $terminos]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $proveedorId = (int) ($this->route('proveedor')?->id ?? $this->route('proveedor') ?? 0);
        $contrato = $this->route('contrato');
        $contratoId = (int) ($contrato?->id ?? $contrato ?? 0);

        return [
            'proyecto_id' => [
                'required',
                'integer',
                Rule::exists('proyectos', 'id'),
            ],
            'uuid' => [
                'nullable',
                'uuid',
                Rule::unique('contratos_pieza', 'uuid')->ignore($contratoId > 0 ? $contratoId : null),
            ],
            'nombre' => ['required', 'string', 'max:160'],
            'folio_interno' => ['nullable', 'string', 'max:40'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'direccion' => ['nullable', 'string', 'max:500'],
            'direccion_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'direccion_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'empresa_cliente_id' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where(fn ($query) => $query->where('id', '!=', $proveedorId)),
                function (string $attribute, mixed $value, \Closure $fail) use ($proveedorId): void {
                    if ((int) $value === $proveedorId) {
                        $fail('La empresa cliente debe ser distinta de la empresa que genera el contrato.');
                    }
                },
            ],
            'plazo_estimado' => ['nullable', 'date'],
            'terminos' => ['nullable', 'array'],
            'terminos.activo' => ['nullable', 'boolean'],
            'terminos.tiempo_entrega_activo' => ['nullable', 'boolean'],
            'terminos.inicio_autorizacion_activo' => ['nullable', 'boolean'],
            'terminos.planos_activo' => ['nullable', 'boolean'],
            'terminos.especificaciones_activo' => ['nullable', 'boolean'],
            'terminos.cambios_activo' => ['nullable', 'boolean'],
            'terminos.alcance_activo' => ['nullable', 'boolean'],
            'terminos.cantidad_activo' => ['nullable', 'boolean'],
            'terminos.produccion_activo' => ['nullable', 'boolean'],
            'terminos.garantia_activo' => ['nullable', 'boolean'],
            'terminos.garantia_dias' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'terminos.observaciones' => ['nullable', 'array', 'max:4'],
            'terminos.observaciones.*' => ['nullable', 'string', 'max:500'],
            'datos_parte' => ['nullable', 'array'],
            'datos_parte.usar_constancia' => ['nullable', 'boolean'],
            'datos_parte.usar_encargado' => ['nullable', 'boolean'],
            'datos_parte.usar_cuentas' => ['nullable', 'boolean'],
            'datos_parte.tarjeta_id' => ['nullable', 'integer'],
            'datos_parte.cuenta_ids' => ['nullable', 'array', 'max:1'],
            'datos_parte.cuenta_ids.*' => ['integer'],
            'datos_parte.encargado' => ['nullable', 'array'],
            'datos_parte.encargado.nombre' => ['nullable', 'string', 'max:150'],
            'datos_parte.encargado.cargo' => ['nullable', 'string', 'max:120'],
            'datos_parte.encargado.telefono' => ['nullable', 'string', 'max:40'],
            'datos_parte.encargado.correo' => ['nullable', 'string', 'max:150'],
            'datos_parte.fiscal' => ['nullable', 'array'],
            'datos_parte.fiscal.rfc' => ['nullable', 'string', 'max:20'],
            'datos_parte.fiscal.razon_social' => ['nullable', 'string', 'max:200'],
            'datos_parte.fiscal.regimen' => ['nullable', 'string', 'max:160'],
            'datos_parte.fiscal.direccion' => ['nullable', 'string', 'max:300'],
            'datos_parte.cuentas' => ['nullable', 'array', 'max:1'],
            'datos_parte.cuentas.*.banco' => ['nullable', 'string', 'max:120'],
            'datos_parte.cuentas.*.titular' => ['nullable', 'string', 'max:160'],
            'datos_parte.cuentas.*.clabe' => ['nullable', 'string', 'max:30'],
            'datos_parte.cuentas.*.cuenta' => ['nullable', 'string', 'max:30'],
            'datos_parte.cuentas.*.alias' => ['nullable', 'string', 'max:80'],
            'tipos' => ['required', 'array', 'min:1'],
            'tipos.*.id' => ['nullable', 'integer'],
            'tipos.*.nombre' => ['required', 'string', 'max:160'],
            'tipos.*.clave_base' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9][A-Za-z0-9\-]*$/'],
            'tipos.*.cantidad' => ['required', 'integer', 'min:1', 'max:9999'],
            'tipos.*.unidad_medida' => ['required', 'string', 'max:40'],
            'tipos.*.material' => ['nullable', 'string', 'max:500'],
            'tipos.*.especificaciones_fabricacion' => ['nullable', 'string', 'max:2000'],
            'tipos.*.acabado' => ['nullable', 'string', 'max:500'],
            'tipos.*.caracteristicas_adicionales' => ['nullable', 'array', 'max:8'],
            'tipos.*.caracteristicas_adicionales.*.nombre' => ['nullable', 'string', 'max:80'],
            'tipos.*.caracteristicas_adicionales.*.valor' => ['nullable', 'string', 'max:500'],
            'tipos.*.especificaciones_control_calidad' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $claves = [];
            foreach ($this->input('tipos', []) as $indice => $tipo) {
                $clave = strtolower(trim((string) ($tipo['clave_base'] ?? '')));
                if ($clave !== '' && isset($claves[$clave])) {
                    $validator->errors()->add(
                        'tipos.'.$indice.'.clave_base',
                        'La clave base no se puede repetir en el mismo contrato.'
                    );
                }
                $claves[$clave] = true;

                $adicionales = is_array($tipo['caracteristicas_adicionales'] ?? null)
                    ? $tipo['caracteristicas_adicionales']
                    : [];
                foreach ($adicionales as $extraIndice => $extra) {
                    if (! is_array($extra)) {
                        continue;
                    }
                    $nombre = trim((string) ($extra['nombre'] ?? ''));
                    $valor = trim((string) ($extra['valor'] ?? ''));
                    if (($nombre === '') !== ($valor === '')) {
                        $validator->errors()->add(
                            'tipos.'.$indice.'.caracteristicas_adicionales.'.$extraIndice,
                            'Cada característica adicional necesita nombre y valor.'
                        );
                    }
                }
            }

            $idsCuenta = array_values(array_filter(array_map('intval', (array) $this->input('datos_parte.cuenta_ids', []))));
            $cuentasManuales = array_values(array_filter(
                (array) $this->input('datos_parte.cuentas', []),
                fn ($cuenta) => is_array($cuenta) && (
                    trim((string) ($cuenta['banco'] ?? '')) !== ''
                    || trim((string) ($cuenta['titular'] ?? '')) !== ''
                    || trim((string) ($cuenta['clabe'] ?? '')) !== ''
                    || trim((string) ($cuenta['cuenta'] ?? '')) !== ''
                )
            ));
            if (count($idsCuenta) + count($cuentasManuales) > 1) {
                $validator->errors()->add('datos_parte.cuenta_ids', 'Solo se puede incluir una cuenta bancaria.');
            }

            $clienteId = (int) $this->input('empresa_cliente_id');
            if ($clienteId > 0 && ! Proveedor::query()->whereKey($clienteId)->exists()) {
                $validator->errors()->add('empresa_cliente_id', 'La empresa cliente no está disponible.');
            }

            $proyectoId = (int) $this->input('proyecto_id');
            $proveedorRuta = (int) ($this->route('proveedor')?->id ?? $this->route('proveedor') ?? 0);
            if ($proyectoId > 0 && $proveedorRuta > 0) {
                $proyecto = Proyecto::query()->with('empresas')->find($proyectoId);
                if (! $proyecto) {
                    $validator->errors()->add('proyecto_id', 'El proyecto no existe.');
                } elseif (! $proyecto->empresas->contains(fn ($e) => (int) $e->proveedor_id === $proveedorRuta
                    && $e->estado === \App\Models\ProyectoEmpresa::ESTADO_ACEPTADO)
                    && (int) $proyecto->empresa_crea_id !== $proveedorRuta) {
                    $validator->errors()->add('proyecto_id', 'Tu empresa no participa en este proyecto.');
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proyecto_id.required' => 'El proyecto es obligatorio.',
            'proyecto_id.exists' => 'El proyecto no existe.',
            'uuid.uuid' => 'El identificador del contrato no es válido.',
            'uuid.unique' => 'El identificador del contrato ya existe.',
            'nombre.required' => 'El nombre del contrato es obligatorio.',
            'nombre.max' => 'El nombre del contrato no debe exceder 160 caracteres.',
            'folio_interno.max' => 'El folio interno admite como máximo 40 caracteres.',
            'empresa_cliente_id.required' => 'La empresa cliente es obligatoria.',
            'empresa_cliente_id.exists' => 'La empresa cliente no existe o es la misma que genera el contrato.',
            'tipos.required' => 'Agrega al menos un concepto.',
            'tipos.min' => 'Agrega al menos un concepto.',
            'tipos.*.nombre.required' => 'El nombre del concepto es obligatorio.',
            'tipos.*.clave_base.required' => 'La clave base es obligatoria.',
            'tipos.*.clave_base.regex' => 'La clave base solo admite letras, números y guiones.',
            'tipos.*.cantidad.required' => 'La cantidad es obligatoria.',
            'tipos.*.cantidad.min' => 'La cantidad mínima es 1.',
            'tipos.*.unidad_medida.required' => 'La unidad de medida es obligatoria.',
        ];
    }

    private function textoLibre(mixed $value): ?string
    {
        $texto = trim((string) $value);

        return $texto !== '' ? $texto : null;
    }

    private function capitalizar(string $value): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if ($value === '') {
            return '';
        }

        if (function_exists('mb_convert_case')) {
            return mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
        }

        return ucwords(strtolower($value));
    }

}
