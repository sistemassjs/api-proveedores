<?php

namespace App\Http\Controllers;

use App\Enums\UserRoleEnumerate;
use App\Http\Requests\Proyecto\CancelarInvitacionProyectoRequest;
use App\Http\Requests\Proyecto\ContestarProyectoRequest;
use App\Http\Requests\Proyecto\GuardarProyectoRequest;
use App\Http\Requests\Proyecto\InvitarProyectoRequest;
use App\Http\Resources\Proyecto\ProyectoResource;
use App\Models\Proyecto;
use App\Models\ProyectoEmpresa;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\UserProveedor;
use App\Notifications\Proyecto\ProyectoInvitacionNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProveedorProyectoController extends Controller
{
    public function index(Request $request, Proveedor $proveedor): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        $filters = $request->only(Proyecto::getFilters());
        $sortBy = in_array($request->input('sort_by'), ['nombre', 'estado', 'plazo_estimado', 'created_at'], true)
            ? (string) $request->input('sort_by')
            : 'created_at';
        $order = strtolower((string) $request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);

        $paginator = Proyecto::query()
            ->paraEmpresa((int) $proveedor->id)
            ->with(Proyecto::eagerListado())
            ->withCount('contratosPieza')
            ->filter($filters)
            ->orderBy($sortBy, $order)
            ->paginate($perPage);

        $data = ProyectoResource::collection($paginator)->resolve();

        return $this->paginated(
            $paginator->setCollection(collect($data)),
            'Proyectos.'
        );
    }

    public function store(GuardarProyectoRequest $request, Proveedor $proveedor): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        $datos = $request->validated();

        $proyecto = DB::transaction(function () use ($datos, $proveedor, $request) {
            $folio = isset($datos['folio'])
                ? (int) $datos['folio']
                : Proyecto::siguienteFolio((int) $proveedor->id);

            $proyecto = Proyecto::query()->create([
                'empresa_crea_id' => $proveedor->id,
                'folio' => $folio,
                'nombre' => trim($datos['nombre']),
                'clave' => $datos['clave'] ?? null,
                'descripcion' => $datos['descripcion'] ?? null,
                'notas_internas' => $datos['notas_internas'] ?? null,
                'estado' => $datos['estado'] ?? Proyecto::ESTADO_ACTIVO,
                'plazo_estimado' => $datos['plazo_estimado'] ?? null,
                'fecha_inicio' => $datos['fecha_inicio'] ?? null,
                'direccion_obra' => $datos['direccion_obra'] ?? null,
                'direccion_obra_lat' => $datos['direccion_obra_lat'] ?? null,
                'direccion_obra_lng' => $datos['direccion_obra_lng'] ?? null,
                'creado_por_user_id' => $request->user()->id,
            ]);

            ProyectoEmpresa::query()->create([
                'proyecto_id' => $proyecto->id,
                'proveedor_id' => $proveedor->id,
                'estado' => ProyectoEmpresa::ESTADO_ACEPTADO,
                'invitado_en' => null,
                'respondido_en' => now(),
            ]);

            return $proyecto;
        });

        return $this->success(
            new ProyectoResource($proyecto->fresh(Proyecto::eagerLodable())->loadCount('contratosPieza')),
            'Proyecto creado.',
            201
        );
    }

    public function show(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $proyecto)) {
            return $respuesta;
        }

        $proyecto->load(Proyecto::eagerLodable())->loadCount('contratosPieza');

        return $this->success(
            new ProyectoResource($proyecto),
            'Proyecto.'
        );
    }

    public function update(GuardarProyectoRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloParticipanteAceptado($proveedor, $proyecto)) {
            return $respuesta;
        }

        $datos = $request->validated();

        $payload = [
            'nombre' => trim($datos['nombre']),
            'clave' => $datos['clave'] ?? null,
            'descripcion' => $datos['descripcion'] ?? null,
            'notas_internas' => $datos['notas_internas'] ?? null,
            'plazo_estimado' => $datos['plazo_estimado'] ?? null,
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'direccion_obra' => $datos['direccion_obra'] ?? null,
            'estado' => $datos['estado'] ?? $proyecto->estado,
        ];

        if (array_key_exists('direccion_obra_lat', $datos) || array_key_exists('direccion_obra_lng', $datos)) {
            $payload['direccion_obra_lat'] = $datos['direccion_obra_lat'] ?? null;
            $payload['direccion_obra_lng'] = $datos['direccion_obra_lng'] ?? null;
        }

        if (array_key_exists('folio', $datos) && $datos['folio'] !== null) {
            $payload['folio'] = (int) $datos['folio'];
        }

        $proyecto->update($payload);

        return $this->success(
            new ProyectoResource($proyecto->fresh([...Proyecto::eagerLodable()])->loadCount('contratosPieza')),
            'Proyecto actualizado.'
        );
    }

    public function nextFolio(Request $request, Proveedor $proveedor): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        $folio = (int) Proyecto::query()
            ->where('empresa_crea_id', $proveedor->id)
            ->max('folio') + 1;
        $etiqueta = 'PRY-'.str_pad((string) $folio, 3, '0', STR_PAD_LEFT);

        return $this->success([
            'folio' => $folio,
            'folio_etiqueta' => $etiqueta,
        ], 'Siguiente folio del proyecto.');
    }

    public function destroy(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ((int) $proyecto->empresa_crea_id !== (int) $proveedor->id) {
            return $this->error('Solo la empresa que creó el proyecto puede eliminarlo.', null, 403);
        }

        if ($proyecto->contratosPieza()->exists()) {
            return $this->error('No se puede eliminar un proyecto con contratos.', null, 422);
        }

        $proyecto->delete();

        return $this->success(null, 'Proyecto eliminado.');
    }

    public function empresasParaInvitar(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloParticipanteAceptado($proveedor, $proyecto)) {
            return $respuesta;
        }

        $excluir = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->whereIn('estado', [
                ProyectoEmpresa::ESTADO_ACEPTADO,
                ProyectoEmpresa::ESTADO_PENDIENTE,
            ])
            ->pluck('proveedor_id')
            ->push((int) $proveedor->id)
            ->unique()
            ->all();

        $buscar = trim((string) $request->input('search', ''));
        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);

        $query = Proveedor::query()
            ->whereNotIn('id', $excluir)
            ->orderBy('nombre_comercial')
            ->select(['id', 'nombre_comercial', 'razon_social', 'rfc']);

        if ($buscar !== '') {
            $query->filter(['search' => $buscar]);
        }

        return $this->paginated(
            $query->paginate($perPage),
            'Empresas candidatas.'
        );
    }

    public function invitar(InvitarProyectoRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloParticipanteAceptado($proveedor, $proyecto)) {
            return $respuesta;
        }

        $invitadoId = (int) $request->validated('proveedor_id');

        if ($invitadoId === (int) $proveedor->id) {
            return $this->error('No puedes invitar a tu propia empresa.', null, 422);
        }

        $participacion = ProyectoEmpresa::query()->firstOrNew([
            'proyecto_id' => $proyecto->id,
            'proveedor_id' => $invitadoId,
        ]);

        if ($participacion->exists && $participacion->estado === ProyectoEmpresa::ESTADO_ACEPTADO) {
            return $this->error('La empresa ya participa en este proyecto.', null, 422);
        }

        if ($participacion->exists && $participacion->estado === ProyectoEmpresa::ESTADO_PENDIENTE) {
            return $this->error('Ya hay una invitación pendiente para esta empresa.', null, 422);
        }

        $participacion->estado = ProyectoEmpresa::ESTADO_PENDIENTE;
        $participacion->invitado_en = now();
        $participacion->respondido_en = null;
        $participacion->save();

        $this->avisarInvitacion($proyecto, $proveedor, $invitadoId);

        return $this->success(
            new ProyectoResource($proyecto->fresh(Proyecto::eagerLodable())->loadCount('contratosPieza')),
            'Invitación enviada.'
        );
    }

    public function cancelarInvitacion(
        CancelarInvitacionProyectoRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloParticipanteAceptado($proveedor, $proyecto)) {
            return $respuesta;
        }

        $invitadoId = (int) $request->validated('proveedor_id');

        $participacion = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $invitadoId)
            ->where('estado', ProyectoEmpresa::ESTADO_PENDIENTE)
            ->first();

        if (! $participacion) {
            return $this->error('No hay una invitación pendiente para esa empresa.', null, 422);
        }

        $participacion->delete();

        return $this->success(
            new ProyectoResource($proyecto->fresh(Proyecto::eagerLodable())->loadCount('contratosPieza')),
            'Invitación cancelada.'
        );
    }

    public function contestar(ContestarProyectoRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        $participacion = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $proveedor->id)
            ->first();

        if (! $participacion || $participacion->estado !== ProyectoEmpresa::ESTADO_PENDIENTE) {
            return $this->error('No hay una invitación pendiente para tu empresa.', null, 422);
        }

        $aceptar = (bool) $request->validated('aceptar');
        $participacion->estado = $aceptar
            ? ProyectoEmpresa::ESTADO_ACEPTADO
            : ProyectoEmpresa::ESTADO_RECHAZADO;
        $participacion->respondido_en = now();
        $participacion->save();

        return $this->success(
            new ProyectoResource($proyecto->fresh(Proyecto::eagerLodable())->loadCount('contratosPieza')),
            $aceptar ? 'Invitación aceptada.' : 'Invitación rechazada.'
        );
    }

    private function autorizarOperacion(Request $request, Proveedor $proveedor): ?JsonResponse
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
            return $this->error('Solo gerencia y supervisión pueden operar proyectos.', null, 403);
        }

        return null;
    }

    private function visiblePara(Proveedor $proveedor, Proyecto $proyecto): ?JsonResponse
    {
        $participa = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $proveedor->id)
            ->exists();

        if ((int) $proyecto->empresa_crea_id !== (int) $proveedor->id && ! $participa) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        return null;
    }

    private function soloParticipanteAceptado(Proveedor $proveedor, Proyecto $proyecto): ?JsonResponse
    {
        $ok = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $proveedor->id)
            ->where('estado', ProyectoEmpresa::ESTADO_ACEPTADO)
            ->exists();

        if (! $ok && (int) $proyecto->empresa_crea_id === (int) $proveedor->id) {
            $ok = true;
        }

        if (! $ok) {
            return $this->error('Tu empresa no puede realizar esta acción en el proyecto.', null, 403);
        }

        return null;
    }

    private function avisarInvitacion(Proyecto $proyecto, Proveedor $empresaInvita, int $empresaInvitadaId): void
    {
        $permitidos = [
            UserRoleEnumerate::GERENTE->value,
            UserRoleEnumerate::SUPERVISOR->value,
        ];

        $userIds = UserProveedor::query()
            ->where('proveedor_id', $empresaInvitadaId)
            ->where('activo', true)
            ->pluck('user_id');

        $usuarios = User::query()
            ->with('role')
            ->whereIn('id', $userIds)
            ->get()
            ->filter(function (User $usuario) use ($empresaInvitadaId, $permitidos) {
                return in_array(
                    $usuario->nombreRolEnProveedor($empresaInvitadaId),
                    $permitidos,
                    true
                );
            })
            ->values();

        if ($usuarios->isEmpty()) {
            Log::warning('Invitación de proyecto sin destinatarios para el push.', [
                'proyecto_id' => $proyecto->id,
                'empresa_invitada_id' => $empresaInvitadaId,
            ]);

            return;
        }

        foreach ($usuarios as $usuario) {
            $aviso = new ProyectoInvitacionNotification($proyecto, $empresaInvita, $empresaInvitadaId);

            foreach ($aviso->via($usuario) as $canal) {
                try {
                    $usuario->notifyNow(clone $aviso, [$canal]);
                } catch (\Throwable $exception) {
                    Log::warning('No se pudo avisar la invitación al proyecto.', [
                        'proyecto_id' => $proyecto->id,
                        'user_id' => $usuario->id,
                        'canal' => $canal,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }
}
