<?php

namespace App\Http\Controllers;

use App\Enums\UserRoleEnumerate;
use App\Http\Requests\Proyecto\CancelarInvitacionProyectoRequest;
use App\Http\Requests\Proyecto\ContestarProyectoRequest;
use App\Http\Requests\Proyecto\GuardarProyectoRequest;
use App\Http\Requests\Proyecto\InvitarProyectoRequest;
use App\Http\Resources\Proyecto\ProyectoResource;
use App\Models\ContratoPieza;
use App\Models\Proyecto;
use App\Models\ProyectoEmpresa;
use App\Models\Proveedor;
use App\Notifications\Proyecto\ProyectoInvitacionNotification;
use App\Notifications\Proyecto\ProyectoInvitacionRespuestaNotification;
use App\Models\ProyectoAccion;
use App\Support\ProyectoAviso;
use App\Support\ProyectoBitacora;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProveedorProyectoController extends Controller
{
    public function __construct(
        private readonly ProyectoBitacora $bitacora
    ) {}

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

        $listado = Proyecto::query()
            ->paraEmpresa((int) $proveedor->id)
            ->with(Proyecto::eagerListado())
            ->withCount([
                'contratosPieza',
                'contratosPieza as contratos_abiertos_count' => fn ($query) => $query->where(
                    'estado',
                    '!=',
                    ContratoPieza::ESTADO_COMPLETADO
                ),
            ])
            ->filter($filters)
            ->orderBy($sortBy, $order);

        if (! $request->filled('estado')) {
            $listado->where('estado', Proyecto::ESTADO_ACTIVO);
        }

        $paginator = $listado->paginate($perPage);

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

        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_crear',
            'Proyecto creado'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
            'Proyecto creado.',
            201
        );
    }

    public function acciones(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloParticipanteAceptado($proveedor, $proyecto)) {
            return $respuesta;
        }

        $acciones = ProyectoAccion::query()
            ->with(['usuario:id,name', 'empresa:id,nombre_comercial,razon_social'])
            ->where('proyecto_id', $proyecto->id)
            ->orderByDesc('id')
            ->limit(150)
            ->get()
            ->map(fn (ProyectoAccion $accion) => [
                'id' => (int) $accion->id,
                'accion' => $accion->accion,
                'detalle' => $accion->detalle,
                'created_at' => $accion->created_at?->format('Y-m-d H:i:s'),
                'usuario' => $accion->usuario?->name,
                'empresa' => $accion->empresa?->nombre_comercial ?: $accion->empresa?->razon_social,
                'contrato_pieza_id' => $accion->contrato_pieza_id,
                'pieza_terminada_id' => $accion->pieza_terminada_id,
            ]);

        return $this->success($acciones, 'Historial del proyecto.');
    }

    public function show(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $proyecto)) {
            return $respuesta;
        }

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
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
            'fecha_inicio' => $datos['fecha_inicio'] ?? null,
            'direccion_obra' => $datos['direccion_obra'] ?? null,
            'estado' => $datos['estado'] ?? $proyecto->estado,
        ];
        if (array_key_exists('plazo_estimado', $datos)) {
            $payload['plazo_estimado'] = $datos['plazo_estimado'];
        }

        if (array_key_exists('direccion_obra_lat', $datos) || array_key_exists('direccion_obra_lng', $datos)) {
            $payload['direccion_obra_lat'] = $datos['direccion_obra_lat'] ?? null;
            $payload['direccion_obra_lng'] = $datos['direccion_obra_lng'] ?? null;
        }

        if (array_key_exists('folio', $datos) && $datos['folio'] !== null) {
            $payload['folio'] = (int) $datos['folio'];
        }

        $proyecto->update($payload);

        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_editar',
            'Proyecto editado'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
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

        if ($proyecto->estaDadoDeBaja()) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        if ((int) $proyecto->empresa_crea_id !== (int) $proveedor->id) {
            return $this->error('Solo la empresa que creó el proyecto puede darlo de baja.', null, 403);
        }

        $proyecto->update(['estado' => Proyecto::ESTADO_CERRADO]);

        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_baja',
            'Proyecto dado de baja'
        );

        return $this->success(null, 'Proyecto dado de baja.');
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
        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_invitar',
            'Empresa invitada'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
            'Invitación enviada.'
        );
    }

    public function reenviarInvitacion(
        InvitarProyectoRequest $request,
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

        $participacion->invitado_en = now();
        $participacion->save();

        $this->avisarInvitacion($proyecto, $proveedor, $invitadoId);
        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_reenviar',
            'Invitación reenviada'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
            'Invitación reenviada.'
        );
    }

    public function quitarEmpresa(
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

        $empresaId = (int) $request->validated('proveedor_id');

        if ($empresaId === (int) $proyecto->empresa_crea_id) {
            return $this->error('No se puede quitar a la empresa que creó el proyecto.', null, 422);
        }

        $participacion = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('proveedor_id', $empresaId)
            ->whereIn('estado', [
                ProyectoEmpresa::ESTADO_ACEPTADO,
                ProyectoEmpresa::ESTADO_RECHAZADO,
            ])
            ->first();

        if (! $participacion) {
            return $this->error('Esa empresa no está vinculada a este proyecto.', null, 422);
        }

        $participacion->delete();
        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_quitar_empresa',
            'Empresa quitada del proyecto'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
            'Empresa quitada del proyecto.'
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
        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            'proyecto_cancelar_invitacion',
            'Invitación cancelada'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
            'Invitación cancelada.'
        );
    }

    public function contestar(ContestarProyectoRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($proyecto->estaDadoDeBaja()) {
            return $this->error('Proyecto no encontrado.', null, 404);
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

        $this->avisarRespuestaInvitacion(
            $proyecto,
            $proveedor,
            $aceptar,
            $request->user()?->id
        );
        $this->bitacora->accion(
            (int) $proyecto->id,
            (int) $proveedor->id,
            $request->user()?->id,
            $aceptar ? 'proyecto_aceptar' : 'proyecto_rechazar',
            $aceptar ? 'Invitación aceptada' : 'Invitación rechazada'
        );

        return $this->success(
            new ProyectoResource($this->proyectoParaRespuesta($proyecto)),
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

        if ($proyecto->estaDadoDeBaja()) {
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

        if ($proyecto->estaDadoDeBaja()) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        return null;
    }

    private function proyectoParaRespuesta(Proyecto $proyecto): Proyecto
    {
        $proyecto = $proyecto->fresh(Proyecto::eagerLodable())->loadCount('contratosPieza');

        $abiertos = ContratoPieza::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('estado', '!=', ContratoPieza::ESTADO_COMPLETADO)
            ->get(['empresa_genera_id', 'empresa_cliente_id']);

        $proyecto->setAttribute('contratos_abiertos_count', $abiertos->count());

        foreach ($proyecto->empresas as $empresa) {
            $empresaId = (int) $empresa->proveedor_id;
            $empresa->setAttribute(
                'contratos_abiertos',
                $abiertos->filter(function (ContratoPieza $contrato) use ($empresaId) {
                    return (int) $contrato->empresa_genera_id === $empresaId
                        || (int) $contrato->empresa_cliente_id === $empresaId;
                })->count()
            );
        }

        return $proyecto;
    }

    private function avisarInvitacion(Proyecto $proyecto, Proveedor $empresaInvita, int $empresaInvitadaId): void
    {
        ProyectoAviso::enviar(
            $empresaInvitadaId,
            null,
            fn () => new ProyectoInvitacionNotification($proyecto, $empresaInvita, $empresaInvitadaId),
            [
                'proyecto_id' => $proyecto->id,
                'empresa_invitada_id' => $empresaInvitadaId,
            ],
            'Invitación de proyecto sin destinatarios para el push.',
            'No se pudo avisar la invitación al proyecto.'
        );
    }

    private function avisarRespuestaInvitacion(
        Proyecto $proyecto,
        Proveedor $empresaResponde,
        bool $acepto,
        ?int $usuarioRespondeId
    ): void {
        $empresas = ProyectoEmpresa::query()
            ->where('proyecto_id', $proyecto->id)
            ->where('estado', ProyectoEmpresa::ESTADO_ACEPTADO)
            ->where('proveedor_id', '!=', $empresaResponde->id)
            ->pluck('proveedor_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        foreach ($empresas as $empresaDestinoId) {
            ProyectoAviso::enviar(
                $empresaDestinoId,
                $usuarioRespondeId,
                fn () => new ProyectoInvitacionRespuestaNotification(
                    $proyecto,
                    $empresaResponde,
                    $acepto,
                    $empresaDestinoId
                ),
                [
                    'proyecto_id' => $proyecto->id,
                    'empresa_responde_id' => $empresaResponde->id,
                    'acepto' => $acepto,
                ],
                'Respuesta de invitación sin destinatarios para el push.',
                'No se pudo avisar la respuesta a la invitación del proyecto.'
            );
        }
    }
}
