<?php

namespace App\Http\Controllers;

use App\Enums\UserRoleEnumerate;
use App\Http\Requests\ControlCalidad\RegistrarPiezaTerminadaRequest;
use App\Http\Resources\ControlCalidad\PiezaTerminadaResource;
use App\Models\ContratoPieza;
use App\Models\PiezaTerminada;
use App\Models\Proyecto;
use App\Models\ProyectoEmpresa;
use App\Models\Proveedor;
use App\Models\Role;
use App\Models\User;
use App\Models\UserProveedor;
use App\Notifications\ControlCalidad\PiezaTerminadaNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ProveedorProduccionController extends Controller
{
    public function index(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor, $proyecto)) {
            return $respuesta;
        }

        $contratos = $this->contratosProduccion($proveedor, $proyecto)
            ->with(['empresaGenera:id,nombre_comercial,razon_social', 'empresaCliente:id,nombre_comercial,razon_social'])
            ->withSum('tipos as cantidad_contratada', 'cantidad')
            ->withCount('piezasTerminadas')
            ->orderByDesc('folio')
            ->get()
            ->map(function (ContratoPieza $contrato) {
                $contratadas = (int) ($contrato->cantidad_contratada ?? 0);
                $terminadas = (int) ($contrato->piezas_terminadas_count ?? 0);

                return [
                    'id' => $contrato->id,
                    'nombre' => $contrato->nombre,
                    'folio' => (int) $contrato->folio,
                    'folio_etiqueta' => $contrato->folioEtiqueta(),
                    'estado' => $contrato->estado,
                    'empresa_genera' => $contrato->empresaGenera?->nombre_comercial ?: $contrato->empresaGenera?->razon_social,
                    'empresa_cliente' => $contrato->empresaCliente?->nombre_comercial ?: $contrato->empresaCliente?->razon_social,
                    'contratadas' => $contratadas,
                    'terminadas' => $terminadas,
                    'pendientes' => max(0, $contratadas - $terminadas),
                ];
            })
            ->values();

        return $this->success([
            'contratos' => $contratos,
            'piezas' => $this->piezasVisibles($proveedor, $proyecto)
                ->with(PiezaTerminada::eagerLodable())
                ->orderByDesc('id')
                ->limit(50)
                ->get()
                ->pipe(fn ($piezas) => PiezaTerminadaResource::collection($piezas)->resolve()),
        ], 'Producción del proyecto.');
    }

    public function piezas(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor, $proyecto)) {
            return $respuesta;
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);
        $paginator = $this->piezasVisibles($proveedor, $proyecto)
            ->with(PiezaTerminada::eagerLodable())
            ->orderByDesc('id')
            ->paginate($perPage);

        $data = PiezaTerminadaResource::collection($paginator)->resolve();

        return $this->paginated(
            $paginator->setCollection(collect($data)),
            'Piezas terminadas.'
        );
    }

    public function show(Request $request, Proveedor $proveedor, Proyecto $proyecto, PiezaTerminada $pieza): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor, $proyecto)) {
            return $respuesta;
        }

        if ($respuesta = $this->piezaVisible($proveedor, $proyecto, $pieza)) {
            return $respuesta;
        }

        return $this->success(
            new PiezaTerminadaResource($pieza->load(PiezaTerminada::eagerLodable())),
            'Pieza terminada.'
        );
    }

    public function store(
        RegistrarPiezaTerminadaRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor, $proyecto)) {
            return $respuesta;
        }

        $datos = $request->validated();
        $contrato = ContratoPieza::query()->find((int) $datos['contrato_id']);
        if (! $contrato || (int) $contrato->proyecto_id !== (int) $proyecto->id) {
            return $this->error('Contrato no encontrado.', null, 404);
        }

        if (! $this->contratoVisibleEnProduccion($proveedor, $contrato)) {
            return $this->error('Contrato no encontrado.', null, 404);
        }

        $archivo = $request->file('foto');
        $pieza = DB::transaction(function () use ($proyecto, $contrato, $proveedor, $request, $datos, $archivo) {
            $bloqueado = ContratoPieza::query()
                ->whereKey($contrato->id)
                ->lockForUpdate()
                ->first();

            $contratadas = (int) $bloqueado->tipos()->sum('cantidad');
            $terminadas = (int) $bloqueado->piezasTerminadas()->count();
            if ($terminadas >= $contratadas) {
                return null;
            }

            $pieza = PiezaTerminada::query()->create([
                'proyecto_id' => $proyecto->id,
                'contrato_pieza_id' => $bloqueado->id,
                'foto_nombre' => $archivo->getClientOriginalName(),
                'foto_ruta' => '',
                'lat' => $datos['lat'],
                'lng' => $datos['lng'],
                'registrado_por_user_id' => $request->user()?->id,
                'empresa_registro_id' => $proveedor->id,
            ]);

            $ruta = $archivo->store(
                'control-calidad/produccion/'.$proyecto->id.'/'.$pieza->id,
                'public'
            );
            $pieza->foto_ruta = $ruta;
            $pieza->save();

            return $pieza;
        });

        if (! $pieza) {
            return $this->error('No se pueden registrar más piezas de las solicitadas en este contrato.', null, 422);
        }

        $pieza->load(array_merge(PiezaTerminada::eagerLodable(), ['proyecto:id,nombre']));
        $this->avisarEmpresas($pieza, $request->user()?->id);

        return $this->success(
            new PiezaTerminadaResource($pieza),
            'Pieza terminada registrada.',
            201
        );
    }

    private function autorizarOperacion(Request $request, Proveedor $proveedor, Proyecto $proyecto): ?JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->tieneAccesoAProveedor((int) $proveedor->id)) {
            return $this->error('No tienes acceso a esta empresa.', null, 403);
        }

        $rol = $user->nombreRolEnProveedor((int) $proveedor->id);
        $permitidos = [
            UserRoleEnumerate::GERENTE->value,
            UserRoleEnumerate::SUPERVISOR->value,
        ];

        if (! in_array($rol, $permitidos, true)) {
            return $this->error('Solo gerencia y supervisión pueden operar la producción.', null, 403);
        }

        $aceptado = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $proveedor->id)
            ->where('estado', ProyectoEmpresa::ESTADO_ACEPTADO)
            ->exists();

        if (! $aceptado && (int) $proyecto->empresa_crea_id !== (int) $proveedor->id) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        if (! $aceptado) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        return null;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    private function contratosProduccion(Proveedor $proveedor, Proyecto $proyecto)
    {
        return ContratoPieza::query()
            ->where('proyecto_id', $proyecto->id)
            ->where(function ($query) use ($proveedor) {
                $query->where('empresa_genera_id', $proveedor->id)
                    ->orWhere(function ($cliente) use ($proveedor) {
                        $cliente->where('empresa_cliente_id', $proveedor->id)
                            ->where('estado', '!=', ContratoPieza::ESTADO_BORRADOR);
                    });
            });
    }

    private function contratoVisibleEnProduccion(Proveedor $proveedor, ContratoPieza $contrato): bool
    {
        $esGenerador = (int) $contrato->empresa_genera_id === (int) $proveedor->id;
        $esCliente = (int) $contrato->empresa_cliente_id === (int) $proveedor->id;

        if (! $esGenerador && ! $esCliente) {
            return false;
        }

        if ($esCliente && ! $esGenerador && $contrato->estado === ContratoPieza::ESTADO_BORRADOR) {
            return false;
        }

        return true;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<PiezaTerminada>
     */
    private function piezasVisibles(Proveedor $proveedor, Proyecto $proyecto)
    {
        return PiezaTerminada::query()
            ->where('proyecto_id', $proyecto->id)
            ->whereHas('contrato', function ($query) use ($proveedor) {
                $query->where(function ($visibles) use ($proveedor) {
                    $visibles->where('empresa_genera_id', $proveedor->id)
                        ->orWhere(function ($cliente) use ($proveedor) {
                            $cliente->where('empresa_cliente_id', $proveedor->id)
                                ->where('estado', '!=', ContratoPieza::ESTADO_BORRADOR);
                        });
                });
            });
    }

    private function piezaVisible(Proveedor $proveedor, Proyecto $proyecto, PiezaTerminada $pieza): ?JsonResponse
    {
        if ((int) $pieza->proyecto_id !== (int) $proyecto->id) {
            return $this->error('Pieza no encontrada.', null, 404);
        }

        $pieza->loadMissing('contrato');
        $contrato = $pieza->contrato;
        if (! $contrato || ! $this->contratoVisibleEnProduccion($proveedor, $contrato)) {
            return $this->error('Pieza no encontrada.', null, 404);
        }

        return null;
    }

    private function avisarEmpresas(PiezaTerminada $pieza, ?int $usuarioRegistroId): void
    {
        $contrato = $pieza->contrato;
        if (! $contrato) {
            return;
        }

        $roles = Role::query()
            ->whereIn('nombre', [
                UserRoleEnumerate::GERENTE->value,
                UserRoleEnumerate::SUPERVISOR->value,
            ])
            ->pluck('id');

        $empresas = [(int) $contrato->empresa_genera_id];
        if ($contrato->estado !== ContratoPieza::ESTADO_BORRADOR) {
            $empresas[] = (int) $contrato->empresa_cliente_id;
        }
        $empresas = array_values(array_unique($empresas));

        foreach ($empresas as $empresaId) {
            $userIds = UserProveedor::query()
                ->where('proveedor_id', $empresaId)
                ->where('activo', true)
                ->whereIn('role_id', $roles)
                ->pluck('user_id')
                ->filter(fn ($id) => (int) $id !== (int) $usuarioRegistroId)
                ->values();

            $usuarios = User::query()->whereIn('id', $userIds)->get();
            if ($usuarios->isEmpty()) {
                continue;
            }

            try {
                Notification::send($usuarios, new PiezaTerminadaNotification($pieza, $empresaId));
            } catch (\Throwable $exception) {
                Log::warning('No se pudo avisar la pieza terminada.', [
                    'pieza_terminada_id' => $pieza->id,
                    'proveedor_id' => $empresaId,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
