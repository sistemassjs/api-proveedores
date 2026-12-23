<?php

namespace App\Services\ControlCalidad;

use App\Models\ArchivoContratoPieza;
use App\Models\ContratoPieza;
use App\Models\ContratoPiezaTipo;
use Illuminate\Support\Facades\Storage;

class ContratoPiezaGeneracionService
{
    /**
     * El contrato guarda la cantidad del concepto. No genera una pieza por unidad.
     *
     * @param  list<array{id?: int|null, nombre: string, clave_base: string, cantidad: int, unidad_medida: string, material?: string|null, especificaciones_fabricacion?: string|null, acabado?: string|null, caracteristicas_adicionales?: list<array{nombre?: string, valor?: string}>|null, especificaciones_control_calidad?: string|null}>  $tipos
     */
    public function sincronizarTipos(ContratoPieza $contrato, array $tipos): void
    {
        $this->eliminarPiezasGeneradas($contrato);

        $existentes = $contrato->tipos()->get()->keyBy('id');
        $conservar = [];

        foreach (array_values($tipos) as $indice => $tipo) {
            $payload = [
                'orden' => $indice + 1,
                'nombre' => trim((string) $tipo['nombre']),
                'clave_base' => trim((string) $tipo['clave_base']),
                'cantidad' => (int) $tipo['cantidad'],
                'unidad_medida' => $this->unidad($tipo['unidad_medida'] ?? null),
                'material' => $this->texto($tipo['material'] ?? null),
                'especificaciones_fabricacion' => $this->texto($tipo['especificaciones_fabricacion'] ?? null),
                'acabado' => $this->texto($tipo['acabado'] ?? null),
                'caracteristicas_adicionales' => $this->caracteristicas($tipo['caracteristicas_adicionales'] ?? null),
                'especificaciones_control_calidad' => $this->texto($tipo['especificaciones_control_calidad'] ?? null),
                'estado_autorizacion' => ContratoPiezaTipo::AUTORIZACION_PENDIENTE,
                'autorizado_por_user_id' => null,
                'autorizado_en' => null,
                'motivo_rechazo' => null,
            ];

            $id = (int) ($tipo['id'] ?? 0);
            $actual = $id > 0 ? $existentes->get($id) : null;

            if ($actual instanceof ContratoPiezaTipo) {
                $actual->update($payload);
                $conservar[] = (int) $actual->id;

                continue;
            }

            $creado = $contrato->tipos()->create($payload);
            $conservar[] = (int) $creado->id;
        }

        $quitar = $existentes->keys()->diff($conservar);
        foreach ($quitar as $tipoId) {
            $tipo = $existentes->get($tipoId);
            if ($tipo instanceof ContratoPiezaTipo) {
                $this->eliminarArchivosDeTipo($tipo);
                $tipo->delete();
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
            ->whereIn('alcance', [
                ArchivoContratoPieza::ALCANCE_PLANO,
                ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO,
            ])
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
        $planos = $contrato->archivos
            ->filter(fn ($archivo) => $archivo->esPlanoAutorizable())
            ->values();

        if ($tipos->isEmpty()) {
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

    public function conceptosSinPlano(ContratoPieza $contrato): bool
    {
        $contrato->loadMissing(['tipos.archivos', 'archivos']);

        $planosContrato = $contrato->archivos
            ->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO)
            ->count();

        if ($planosContrato > 0) {
            return false;
        }

        if ($contrato->tipos->isEmpty()) {
            return true;
        }

        return $contrato->tipos->contains(function (ContratoPiezaTipo $tipo) {
            $planos = $tipo->relationLoaded('archivos')
                ? $tipo->archivos
                : $tipo->archivos()->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO)->get();

            return $planos->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO)->isEmpty();
        });
    }

    private function eliminarPiezasGeneradas(ContratoPieza $contrato): void
    {
        $archivos = $contrato->archivos()
            ->where('alcance', ArchivoContratoPieza::ALCANCE_PLANO_PIEZA)
            ->get();

        foreach ($archivos as $archivo) {
            $this->borrarDelDisco($archivo->ruta);
            $archivo->delete();
        }

        $contrato->piezas()->delete();
    }

    private function eliminarArchivosDeTipo(ContratoPiezaTipo $tipo): void
    {
        $archivos = $tipo->archivos()->get();

        foreach ($archivos as $archivo) {
            $this->borrarDelDisco($archivo->ruta);
            $archivo->delete();
        }
    }

    private function unidad(mixed $unidad): string
    {
        $valor = trim((string) $unidad);

        return $valor !== '' ? $valor : 'pza';
    }

    private function texto(mixed $valor): ?string
    {
        $texto = trim((string) $valor);

        return $texto !== '' ? $texto : null;
    }

    /**
     * @return list<array{nombre: string, valor: string}>|null
     */
    private function caracteristicas(mixed $valor): ?array
    {
        if (! is_array($valor)) {
            return null;
        }

        $items = [];
        foreach ($valor as $item) {
            if (! is_array($item)) {
                continue;
            }
            $nombre = trim((string) ($item['nombre'] ?? ''));
            $valorItem = trim((string) ($item['valor'] ?? ''));
            if ($nombre === '' || $valorItem === '') {
                continue;
            }
            $items[] = [
                'nombre' => $nombre,
                'valor' => $valorItem,
            ];
        }

        return $items === [] ? null : $items;
    }

    private function borrarDelDisco(?string $ruta): void
    {
        if ($ruta === null || $ruta === '') {
            return;
        }

        Storage::disk('public')->delete($ruta);
    }
}
