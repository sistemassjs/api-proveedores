<?php

namespace App\Support;

use App\Enums\EstadoCuentaBancaria;
use App\Models\ConfigEmisorReceptorPresupuesto;
use App\Models\ContratoPieza;
use App\Models\CuentaBancaria;
use App\Models\Proveedor;
use App\Support\PublicStorageUrl;

class ContratoPiezaDatosParte
{
    /**
     * @return array<string, mixed>
     */
    public function vistaPrevia(Proveedor $empresa): array
    {
        $empresa->loadMissing('cuentasBancarias');
        $cuentas = $this->cuentasUsables($empresa);
        $tarjetas = $this->tarjetas($empresa);

        return [
            'tiene_constancia' => $this->tieneConstancia($empresa),
            'tiene_cuentas' => $cuentas !== [],
            'tiene_tarjetas' => $tarjetas !== [],
            'fiscal' => $this->fiscal($empresa),
            'tarjetas' => $tarjetas,
            'cuentas' => $cuentas,
        ];
    }

    /**
     * @param  array<string, mixed>  $decision
     * @return array<string, mixed>
     */
    public function decision(Proveedor $empresa, array $decision): array
    {
        $vista = $this->vistaPrevia($empresa);
        $tarjeta = null;
        $representante = null;
        if (! empty($decision['usar_encargado'])) {
            $tarjetaId = (int) ($decision['tarjeta_id'] ?? 0);
            foreach ($vista['tarjetas'] as $item) {
                if ($tarjetaId > 0 && (int) $item['id'] === $tarjetaId) {
                    $tarjeta = $item;
                    break;
                }
            }
            $representante = $tarjeta ? [
                'nombre' => $tarjeta['nombre'],
                'cargo' => $tarjeta['cargo'],
                'telefono' => $tarjeta['telefono'],
                'correo' => $tarjeta['correo'],
            ] : $this->encargadoManual($decision['encargado'] ?? null);
        }

        $fiscal = null;
        if (! empty($decision['usar_constancia'])) {
            $enviado = is_array($decision['fiscal'] ?? null) ? $decision['fiscal'] : null;
            $fiscal = $this->fiscalExistente($enviado) ?? $this->fiscalExistente($vista['fiscal']);
        }

        $ids = array_map('intval', (array) ($decision['cuenta_ids'] ?? []));
        $cuentas = array_values(array_filter(
            $vista['cuentas'],
            fn (array $cuenta) => in_array((int) $cuenta['id'], $ids, true)
        ));
        foreach ((array) ($decision['cuentas'] ?? []) as $cuenta) {
            $manual = $this->cuentaManual($cuenta);
            if ($manual) {
                $cuentas[] = $manual;
            }
        }
        $cuentas = array_slice($cuentas, 0, 1);

        return [
            'usar_constancia' => $fiscal !== null,
            'usar_encargado' => $representante !== null,
            'usar_cuentas' => $cuentas !== [],
            'tarjeta_id' => $tarjeta['id'] ?? null,
            'fiscal' => $fiscal,
            'representante' => $representante,
            'cuentas' => $cuentas,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function propia(ContratoPieza $contrato, Proveedor $empresa): array
    {
        $clave = $this->clave($contrato, $empresa);
        $guardado = $clave ? ($contrato->datos_partes[$clave] ?? null) : null;
        $vista = $this->vistaPrevia($empresa);
        $puedePreguntar = $clave !== null;

        return [
            'pendiente' => $puedePreguntar && ! is_array($guardado),
            'tiene_constancia' => $vista['tiene_constancia'],
            'tiene_cuentas' => $vista['tiene_cuentas'],
            'tiene_tarjetas' => $vista['tiene_tarjetas'],
            'vista_previa' => $vista,
            'decision' => is_array($guardado) ? $guardado : null,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $datos
     * @return array<string, mixed>
     */
    public function visibles(?array $datos, ContratoPieza $contrato, ?Proveedor $viewer): array
    {
        $datos = is_array($datos) ? $datos : [];
        $salida = [];
        foreach (['genera' => (int) $contrato->empresa_genera_id, 'cliente' => (int) $contrato->empresa_cliente_id] as $clave => $empresaId) {
            $parte = is_array($datos[$clave] ?? null) ? $datos[$clave] : null;
            if (! $parte) {
                continue;
            }
            $propia = $viewer && (int) $viewer->id === $empresaId;
            $incluido = ! empty($parte['usar_constancia']) || ! empty($parte['usar_cuentas']) || ! empty($parte['usar_encargado']);
            if ($propia || $incluido) {
                $salida[$clave] = $this->parteVisible($parte);
            }
        }

        return $salida;
    }

    /**
     * @param  array<string, mixed>  $parte
     * @return array<string, mixed>
     */
    private function parteVisible(array $parte): array
    {
        if (! is_array($parte['fiscal'] ?? null)) {
            return $parte;
        }
        $ruta = trim((string) ($parte['fiscal']['constancia_ruta'] ?? ''));
        unset($parte['fiscal']['constancia_ruta']);
        $parte['fiscal']['constancia_url'] = $ruta !== '' ? PublicStorageUrl::make($ruta) : null;
        $parte['fiscal']['tiene_constancia'] = $ruta !== '';

        return $parte;
    }

    public function clave(ContratoPieza $contrato, Proveedor $empresa): ?string
    {
        if ((int) $contrato->empresa_genera_id === (int) $empresa->id) {
            return 'genera';
        }
        if ((int) $contrato->empresa_cliente_id === (int) $empresa->id) {
            return 'cliente';
        }

        return null;
    }

    /**
     * @return array{nombre: string, cargo: ?string, telefono: ?string, correo: ?string}|null
     */
    private function encargadoManual(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }
        $nombre = $this->texto($raw['nombre'] ?? null, 150);
        if ($nombre === null) {
            return null;
        }

        return [
            'nombre' => $nombre,
            'cargo' => $this->texto($raw['cargo'] ?? null, 120),
            'telefono' => $this->texto($raw['telefono'] ?? null, 40),
            'correo' => $this->texto($raw['correo'] ?? null, 150),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $fiscal
     * @return array{rfc: ?string, razon_social: ?string, regimen: ?string, direccion: ?string}|null
     */
    private function fiscalExistente(?array $fiscal): ?array
    {
        if (! is_array($fiscal)) {
            return null;
        }
        $salida = [
            'rfc' => $this->texto($fiscal['rfc'] ?? null, 20, true),
            'razon_social' => $this->texto($fiscal['razon_social'] ?? null, 200),
            'regimen' => $this->texto($fiscal['regimen'] ?? null, 160),
            'direccion' => $this->texto($fiscal['direccion'] ?? null, 300),
            'constancia_ruta' => $this->texto($fiscal['constancia_ruta'] ?? null, 255),
            'constancia_nombre' => $this->texto($fiscal['constancia_nombre'] ?? null, 160),
        ];
        if (
            $salida['rfc'] === null
            && $salida['razon_social'] === null
            && $salida['regimen'] === null
            && $salida['direccion'] === null
            && $salida['constancia_ruta'] === null
        ) {
            return null;
        }

        return $salida;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function cuentaManual(mixed $raw): ?array
    {
        if (! is_array($raw) || (int) ($raw['id'] ?? 0) > 0) {
            return null;
        }
        $banco = $this->texto($raw['banco'] ?? null, 120);
        $clabe = preg_replace('/\s+/', '', (string) ($raw['clabe'] ?? '')) ?: null;
        if ($clabe !== null) {
            $clabe = substr($clabe, 0, 30);
        }
        $cuenta = $this->texto($raw['cuenta'] ?? null, 30);
        if ($banco === null && $clabe === null && $cuenta === null) {
            return null;
        }

        return [
            'id' => null,
            'alias' => $this->texto($raw['alias'] ?? null, 80),
            'banco' => $banco,
            'titular' => $this->texto($raw['titular'] ?? null, 160),
            'clabe' => $clabe,
            'cuenta' => $cuenta,
            'preferida' => false,
        ];
    }

    private function texto(mixed $value, int $max, bool $mayusculas = false): ?string
    {
        $texto = trim((string) $value);
        if ($texto === '') {
            return null;
        }
        if ($mayusculas) {
            $texto = mb_strtoupper($texto);
        }

        return mb_substr($texto, 0, $max);
    }

    private function tieneConstancia(Proveedor $empresa): bool
    {
        return trim((string) $empresa->constancia_fiscal) !== '';
    }

    /**
     * @return array<string, string|null>
     */
    private function fiscal(Proveedor $empresa): array
    {
        $direccion = trim(implode(', ', array_filter([
            trim((string) $empresa->calle),
            trim((string) $empresa->numero_exterior),
            trim((string) $empresa->colonia),
            trim((string) $empresa->ciudad),
            trim((string) $empresa->estado),
            trim((string) $empresa->codigo_postal),
        ])));

        return [
            'rfc' => $empresa->rfc,
            'razon_social' => $empresa->razon_social,
            'regimen' => $empresa->regimen_fiscal_nombre,
            'direccion' => $direccion !== '' ? $direccion : $empresa->direccion_empresa,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tarjetas(Proveedor $empresa): array
    {
        return ConfigEmisorReceptorPresupuesto::query()
            ->where('proveedor_id', $empresa->id)
            ->where('tipo', ConfigEmisorReceptorPresupuesto::TIPO_EMISOR)
            ->whereIn('estado', [
                ConfigEmisorReceptorPresupuesto::ESTADO_ACTIVO,
                ConfigEmisorReceptorPresupuesto::ESTADO_DEFAULT,
            ])
            ->orderByDesc('estado')
            ->orderBy('id')
            ->get()
            ->map(function (ConfigEmisorReceptorPresupuesto $tarjeta) {
                $persona = $tarjeta->snapshotEmisorPersona();

                return [
                    'id' => (int) $tarjeta->id,
                    'nombre' => $persona['nombre'],
                    'cargo' => $persona['puesto'],
                    'telefono' => $persona['telefono'],
                    'correo' => $persona['correo'],
                ];
            })
            ->filter(fn (array $tarjeta) => trim((string) ($tarjeta['nombre'] ?? '')) !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function cuentasUsables(Proveedor $empresa): array
    {
        $excluidas = [
            EstadoCuentaBancaria::INACTIVA,
            EstadoCuentaBancaria::BLOQUEADA,
            EstadoCuentaBancaria::ELIMINADA,
        ];

        return $empresa->cuentasBancarias
            ->filter(function (CuentaBancaria $cuenta) use ($excluidas) {
                $estatus = $cuenta->estatus instanceof EstadoCuentaBancaria
                    ? $cuenta->estatus
                    : EstadoCuentaBancaria::tryFrom((string) $cuenta->estatus);

                return $estatus === null || ! in_array($estatus, $excluidas, true);
            })
            ->sortByDesc(fn (CuentaBancaria $cuenta) => (int) $cuenta->preferida)
            ->values()
            ->map(fn (CuentaBancaria $cuenta) => $this->cuenta($cuenta))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function cuenta(CuentaBancaria $cuenta): array
    {
        return [
            'id' => (int) $cuenta->id,
            'alias' => $cuenta->alias,
            'banco' => $cuenta->banco_nombre,
            'banco_clave' => $cuenta->banco_clave,
            'titular' => $cuenta->titular_cuenta,
            'clabe' => $cuenta->clabe,
            'cuenta' => $cuenta->cuenta,
            'preferida' => (bool) $cuenta->preferida,
        ];
    }
}
