<?php

namespace App\Services\ControlCalidad;

use App\Models\ArchivoContratoPieza;
use App\Models\ContratoPieza;
use App\Models\ContratoPiezaTipo;
use Illuminate\Support\Facades\Storage;

class ContratoPiezaGeneracionService
{
    /**
     * @param  list<array{nombre: string, clave_base: string, piezas_por_kit: int, prefijo_serie: string, kits: list<int>}>  $tipos
     */
    public static function validarSeries(array $tipos): ?string
    {
        $vistas = [];

        foreach ($tipos as $tipo) {
            $prefijo = trim((string) ($tipo['prefijo_serie'] ?? ''));
            $kits = array_map('intval', $tipo['kits'] ?? []);
            $piezasPorKit = (int) ($tipo['piezas_por_kit'] ?? 0);

            foreach ($kits as $kit) {
                for ($consecutivo = 1; $consecutivo <= $piezasPorKit; $consecutivo++) {
                    $serie = self::serie($prefijo, $kit, $consecutivo);
                    if (isset($vistas[$serie])) {
                        return 'La serie '.$serie.' se repite en el contrato.';
                    }
                    $vistas[$serie] = true;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<array{nombre: string, clave_base: string, piezas_por_kit: int, prefijo_serie: string, kits: list<int>}>  $tipos
     * @return list<array{nombre: string, clave_base: string, piezas_por_kit: int, prefijo_serie: string, kits: list<int>, orden: int, piezas: list<array{orden: int, numero_kit: int, consecutivo: int, clave: string, serie: string}>}>
     */
    public static function expandir(array $tipos): array
    {
        $bloques = [];
        $ordenPieza = 0;

        foreach (array_values($tipos) as $indice => $tipo) {
            $claveBase = trim((string) $tipo['clave_base']);
            $prefijo = trim((string) $tipo['prefijo_serie']);
            $piezasPorKit = (int) $tipo['piezas_por_kit'];
            $kits = array_values(array_map('intval', $tipo['kits']));
            $piezas = [];

            foreach ($kits as $kit) {
                for ($consecutivo = 1; $consecutivo <= $piezasPorKit; $consecutivo++) {
                    $ordenPieza++;
                    $piezas[] = [
                        'orden' => $ordenPieza,
                        'numero_kit' => $kit,
                        'consecutivo' => $consecutivo,
                        'clave' => self::clave($claveBase, $consecutivo),
                        'serie' => self::serie($prefijo, $kit, $consecutivo),
                    ];
                }
            }

            $bloques[] = [
                'orden' => $indice + 1,
                'nombre' => trim((string) $tipo['nombre']),
                'clave_base' => $claveBase,
                'piezas_por_kit' => $piezasPorKit,
                'prefijo_serie' => $prefijo,
                'kits' => $kits,
                'piezas' => $piezas,
            ];
        }

        return $bloques;
    }

    /**
     * @param  list<array{nombre: string, clave_base: string, piezas_por_kit: int, prefijo_serie: string, kits: list<int>}>  $tipos
     */
    public function sincronizarTipos(ContratoPieza $contrato, array $tipos): void
    {
        $mensaje = self::validarSeries($tipos);
        if ($mensaje !== null) {
            throw new \InvalidArgumentException($mensaje);
        }

        $this->eliminarArchivosDePiezas($contrato);
        $contrato->tipos()->delete();

        foreach (self::expandir($tipos) as $bloque) {
            $tipo = $contrato->tipos()->create([
                'orden' => $bloque['orden'],
                'nombre' => $bloque['nombre'],
                'clave_base' => $bloque['clave_base'],
                'piezas_por_kit' => $bloque['piezas_por_kit'],
                'prefijo_serie' => $bloque['prefijo_serie'],
                'estado_autorizacion' => ContratoPiezaTipo::AUTORIZACION_PENDIENTE,
            ]);

            foreach ($bloque['piezas'] as $pieza) {
                $tipo->piezas()->create([
                    'contrato_pieza_id' => $contrato->id,
                    'orden' => $pieza['orden'],
                    'numero_kit' => $pieza['numero_kit'],
                    'consecutivo' => $pieza['consecutivo'],
                    'clave' => $pieza['clave'],
                    'serie' => $pieza['serie'],
                ]);
            }
        }
    }

    public function reiniciarAutorizaciones(ContratoPieza $contrato): void
    {
        $contrato->tipos()->update([
            'estado_autorizacion' => ContratoPiezaTipo::AUTORIZACION_PENDIENTE,
            'autorizado_por_user_id' => null,
            'autorizado_en' => null,
            'motivo_rechazo' => null,
        ]);

        $contrato->archivos()
            ->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO)
            ->update([
                'estado_autorizacion' => ArchivoContratoPieza::AUTORIZACION_PENDIENTE,
                'autorizado_por_user_id' => null,
                'autorizado_en' => null,
                'motivo_rechazo' => null,
            ]);
    }

    public function recalcularEstado(ContratoPieza $contrato): void
    {
        $contrato->load(['tipos', 'archivos']);

        $tipos = $contrato->tipos;
        $planos = $contrato->archivos->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO)->values();

        if ($tipos->isEmpty() || $planos->isEmpty()) {
            return;
        }

        $hayRechazo = $tipos->contains(
            fn ($tipo) => $tipo->estado_autorizacion === ContratoPiezaTipo::AUTORIZACION_RECHAZADO
        ) || $planos->contains(
            fn ($plano) => $plano->estado_autorizacion === ArchivoContratoPieza::AUTORIZACION_RECHAZADO
        );

        if ($hayRechazo) {
            $contrato->update(['estado' => ContratoPieza::ESTADO_REQUIERE_CAMBIOS]);

            return;
        }

        $todoAutorizado = $tipos->every(
            fn ($tipo) => $tipo->estado_autorizacion === ContratoPiezaTipo::AUTORIZACION_AUTORIZADO
        ) && $planos->every(
            fn ($plano) => $plano->estado_autorizacion === ArchivoContratoPieza::AUTORIZACION_AUTORIZADO
        );

        $contrato->update([
            'estado' => $todoAutorizado
                ? ContratoPieza::ESTADO_AUTORIZADO
                : ContratoPieza::ESTADO_ENVIADO,
        ]);
    }

    public function eliminarArchivos(ContratoPieza $contrato): void
    {
        $contrato->loadMissing('archivos');

        foreach ($contrato->archivos as $archivo) {
            $this->borrarDelDisco($archivo->ruta);
        }
    }

    public static function consecutivoVisible(int $consecutivo): string
    {
        return str_pad((string) $consecutivo, 2, '0', STR_PAD_LEFT);
    }

    public static function clave(string $claveBase, int $consecutivo): string
    {
        return trim($claveBase).'-'.self::consecutivoVisible($consecutivo);
    }

    public static function serie(string $prefijo, int $kit, int $consecutivo): string
    {
        return trim($prefijo).'-'.$kit.'-'.self::consecutivoVisible($consecutivo);
    }

    private function eliminarArchivosDePiezas(ContratoPieza $contrato): void
    {
        $archivos = $contrato->archivos()
            ->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO_PIEZA)
            ->get();

        foreach ($archivos as $archivo) {
            $this->borrarDelDisco($archivo->ruta);
            $archivo->delete();
        }
    }

    private function borrarDelDisco(?string $ruta): void
    {
        if ($ruta === null || $ruta === '') {
            return;
        }

        Storage::disk('public')->delete($ruta);
    }
}
