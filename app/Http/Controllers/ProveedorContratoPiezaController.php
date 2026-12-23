<?php

namespace App\Http\Controllers;

use App\Enums\UserRoleEnumerate;
use App\Http\Requests\ControlCalidad\GuardarContratoPiezaRequest;
use App\Http\Requests\ControlCalidad\RechazarContratoPiezaRequest;
use App\Http\Requests\ControlCalidad\StoreArchivoContratoPiezaRequest;
use App\Http\Requests\ControlCalidad\StoreArchivoPiezaContratoRequest;
use App\Http\Requests\ControlCalidad\StoreArchivoTipoContratoRequest;
use App\Http\Requests\ControlCalidad\UpdateArchivoContratoPiezaRequest;
use App\Http\Requests\ControlCalidad\VistaPreviaContratoPiezaRequest;
use App\Http\Resources\ControlCalidad\ContratoPiezaResource;
use App\Models\ArchivoContratoPieza;
use App\Models\ContratoPieza;
use App\Models\ContratoPiezaTipo;
use App\Models\PiezaContrato;
use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Notifications\ControlCalidad\ContratoPiezaEnviadoNotification;
use App\Notifications\ControlCalidad\ContratoPiezaModificadoNotification;
use App\Notifications\ControlCalidad\ContratoPiezaRespuestaNotification;
use App\Services\ControlCalidad\ContratoPiezaGeneracionService;
use App\Support\ProyectoAviso;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProveedorContratoPiezaController extends Controller
{
    public function __construct(
        private readonly ContratoPiezaGeneracionService $generacion
    ) {}

    public function empresas(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        $buscar = trim((string) $request->input('search', ''));
        $perPage = min(max((int) $request->input('per_page', 20), 1), 50);

        $query = Proveedor::query()
            ->where('id', '!=', $proveedor->id)
            ->orderBy('nombre_comercial')
            ->select(['id', 'nombre_comercial', 'razon_social']);

        if ($buscar !== '') {
            $query->filter(['search' => $buscar]);
        }

        return $this->paginated(
            $query->paginate($perPage),
            'Empresas encontradas.'
        );
    }

    public function nextFolio(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        $proyecto = $this->proyectoDeRuta($request);
        $folio = (int) ContratoPieza::query()
            ->where('proyecto_id', $proyecto->id)
            ->max('folio') + 1;
        $etiqueta = 'CTR-'.str_pad((string) $folio, 3, '0', STR_PAD_LEFT);

        return $this->success([
            'folio' => $folio,
            'folio_etiqueta' => $etiqueta,
        ], 'Siguiente folio del contrato.');
    }

    public function vistaPrevia(VistaPreviaContratoPiezaRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        $tipos = collect($request->validated('tipos'))->values()->map(function (array $tipo, int $indice) {
            return [
                'orden' => $indice + 1,
                'nombre' => $tipo['nombre'],
                'clave_base' => $tipo['clave_base'],
                'cantidad' => (int) $tipo['cantidad'],
                'unidad_medida' => $tipo['unidad_medida'],
            ];
        })->all();

        return $this->success($tipos, 'Vista previa generada.');
    }

    public function index(Request $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        $proyecto = $this->proyectoDeRuta($request);
        $segmento = $request->input('segmento', 'generados');
        if (! in_array($segmento, ['generados', 'recibidos'], true)) {
            $segmento = 'generados';
        }

        $base = $this->consultaSegmento($proveedor, $segmento)
            ->where('proyecto_id', $proyecto->id);
        $filters = $request->only(ContratoPieza::getFilters());
        unset($filters['empresa_genera_id'], $filters['empresa_cliente_id']);

        $sortBy = in_array($request->input('sort_by'), ['proyecto', 'estado', 'plazo_estimado', 'created_at'], true)
            ? (string) $request->input('sort_by')
            : 'created_at';
        $order = strtolower((string) $request->input('order', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = min(max((int) $request->input('per_page', 15), 1), 50);

        $listado = (clone $base)
            ->with(ContratoPieza::eagerListado())
            ->withCount([
                'tipos',
                'piezas',
                'archivos as planos_count' => fn ($query) => $query->whereIn('alcance', [
                    ArchivoContratoPieza::ALCANCE_PLANO,
                    ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO,
                ]),
            ])
            ->withSum('tipos as cantidad_fabricar', 'cantidad')
            ->withCount('piezasTerminadas')
            ->filter($filters);

        if ($sortBy === 'proyecto') {
            $listado->leftJoin('proyectos', 'proyectos.id', '=', 'contratos_pieza.proyecto_id')
                ->orderBy('proyectos.nombre', $order)
                ->select('contratos_pieza.*');
        } else {
            $listado->orderBy($sortBy, $order);
        }

        $paginator = $listado->paginate($perPage);

        $data = ContratoPiezaResource::collection($paginator)->resolve();

        return $this->paginated(
            $paginator->setCollection(collect($data)),
            'Contratos de piezas.',
            200,
            ['segment_counts' => $this->conteosSegmento($proveedor, $base, $proyecto)]
        );
    }

    public function store(GuardarContratoPiezaRequest $request, Proveedor $proveedor, Proyecto $proyecto): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        $proyecto = $this->proyectoDeRuta($request);
        $datos = $request->validated();

        $contrato = DB::transaction(function () use ($datos, $proveedor, $request, $proyecto) {
            $contrato = ContratoPieza::query()->create([
                'uuid' => $datos['uuid'] ?? (string) \Illuminate\Support\Str::uuid(),
                'nombre' => $datos['nombre'],
                'folio' => ContratoPieza::siguienteFolio((int) $proyecto->id),
                'empresa_genera_id' => $proveedor->id,
                'empresa_cliente_id' => (int) $datos['empresa_cliente_id'],
                'proyecto_id' => $proyecto->id,
                'descripcion' => $datos['descripcion'] ?? null,
                'plazo_estimado' => $datos['plazo_estimado'] ?? null,
                'terminos' => $this->normalizarTerminos($datos['terminos'] ?? null),
                'estado' => ContratoPieza::ESTADO_BORRADOR,
                'creado_por_user_id' => $request->user()->id,
            ]);

            $this->generacion->sincronizarTipos($contrato, $datos['tipos']);

            return $contrato;
        });

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Contrato guardado.',
            201
        );
    }

    public function show(Request $request, Proveedor $proveedor, Proyecto $proyecto, ContratoPieza $contrato): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        return $this->success(
            new ContratoPiezaResource($contrato->load(ContratoPieza::eagerLodable())->loadCount('piezasTerminadas')),
            'Contrato de piezas.'
        );
    }

    public function update(GuardarContratoPiezaRequest $request, Proveedor $proveedor, Proyecto $proyecto, ContratoPieza $contrato): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato no se puede editar.', null, 422);
        }

        if ($respuesta = $this->requerirProyectoRuta($request)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        $proyecto = $this->proyectoDeRuta($request);
        $datos = $request->validated();

        DB::transaction(function () use ($contrato, $datos, $proyecto) {
            $payload = [
                'nombre' => $datos['nombre'],
                'empresa_cliente_id' => (int) $datos['empresa_cliente_id'],
                'proyecto_id' => $proyecto->id,
                'descripcion' => $datos['descripcion'] ?? null,
                'plazo_estimado' => $datos['plazo_estimado'] ?? null,
                'terminos' => $this->normalizarTerminos($datos['terminos'] ?? null),
            ];
            if (! empty($datos['uuid']) && empty($contrato->uuid)) {
                $payload['uuid'] = $datos['uuid'];
            }
            $contrato->update($payload);
            $this->generacion->sincronizarTipos($contrato, $datos['tipos']);
        });

        $contrato = $contrato->fresh(['proyecto', 'empresaGenera', 'empresaCliente']);
        $this->avisarModificacion($contrato, $proveedor, $request->user()?->id);

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Contrato actualizado.'
        );
    }

    public function destroy(Request $request, Proveedor $proveedor, Proyecto $proyecto, ContratoPieza $contrato): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloQuienGenera($proveedor, $contrato)) {
            return $respuesta;
        }

        if ($contrato->estado !== ContratoPieza::ESTADO_BORRADOR) {
            return $this->error('Solo se puede borrar un contrato en borrador.', null, 422);
        }

        if ($contrato->piezasTerminadas()->exists()) {
            return $this->error('No se puede borrar un contrato que ya tiene piezas terminadas.', null, 422);
        }

        DB::transaction(function () use ($contrato) {
            $this->generacion->eliminarArchivos($contrato);
            $contrato->delete();
        });

        return $this->success(null, 'Contrato eliminado.');
    }

    public function enviar(Request $request, Proveedor $proveedor, Proyecto $proyecto, ContratoPieza $contrato): JsonResponse
    {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloQuienGenera($proveedor, $contrato)) {
            return $respuesta;
        }

        if (! $contrato->puedeEnviar()) {
            return $this->error('El contrato no se puede enviar en su estado actual.', null, 422);
        }

        $contrato->loadCount('tipos');

        if ((int) $contrato->tipos_count < 1) {
            return $this->error('El contrato necesita al menos un concepto.', null, 422);
        }

        if ($this->generacion->conceptosSinPlano($contrato)) {
            return $this->error('Cada concepto necesita al menos un plano.', null, 422);
        }

        DB::transaction(function () use ($contrato) {
            $this->generacion->reiniciarAutorizaciones($contrato);
            $contrato->update(['estado' => ContratoPieza::ESTADO_ENVIADO]);
        });

        $this->avisarEmpresaCliente($contrato->fresh(['proyecto']));

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Contrato enviado.'
        );
    }

    public function storeArchivo(
        StoreArchivoContratoPiezaRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato ya no admite archivos.', null, 422);
        }

        $alcance = (string) $request->validated('alcance');
        $archivo = $request->file('archivo');
        $ruta = $archivo->store('control-calidad/contratos/'.$contrato->id, 'public');

        $titulo = trim((string) $request->validated('titulo'));
        $descripcion = trim((string) $request->validated('descripcion'));

        $contrato->archivos()->create([
            'alcance' => $alcance,
            'nombre' => $archivo->getClientOriginalName(),
            'titulo' => $titulo !== '' ? $titulo : $archivo->getClientOriginalName(),
            'descripcion' => $descripcion !== '' ? $descripcion : null,
            'ruta' => $ruta,
            'estado_autorizacion' => $alcance === ArchivoContratoPieza::ALCANCE_PLANO
                ? ArchivoContratoPieza::AUTORIZACION_PENDIENTE
                : null,
        ]);

        $this->avisarModificacion(
            $contrato->fresh(['proyecto', 'empresaGenera', 'empresaCliente']),
            $proveedor,
            $request->user()?->id
        );

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Archivo cargado.',
            201
        );
    }

    public function storeArchivoPieza(
        StoreArchivoPiezaContratoRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        PiezaContrato $pieza
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $pieza->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('La pieza no pertenece a este contrato.', null, 404);
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato ya no admite archivos.', null, 422);
        }

        $archivo = $request->file('archivo');
        $ruta = $archivo->store('control-calidad/contratos/'.$contrato->id.'/piezas/'.$pieza->id, 'public');

        $contrato->archivos()->create([
            'pieza_contrato_id' => $pieza->id,
            'alcance' => ArchivoContratoPieza::ALCANCE_PLANO_PIEZA,
            'nombre' => $archivo->getClientOriginalName(),
            'ruta' => $ruta,
        ]);

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Plano de la pieza cargado.',
            201
        );
    }

    public function storeArchivoTipo(
        StoreArchivoTipoContratoRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ContratoPiezaTipo $tipo
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $tipo->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('El concepto no pertenece a este contrato.', null, 404);
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato ya no admite archivos.', null, 422);
        }

        $archivo = $request->file('archivo');
        $ruta = $archivo->store('control-calidad/contratos/'.$contrato->id.'/conceptos/'.$tipo->id, 'public');

        $contrato->archivos()->create([
            'contrato_pieza_tipo_id' => $tipo->id,
            'alcance' => ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO,
            'nombre' => $archivo->getClientOriginalName(),
            'ruta' => $ruta,
            'estado_autorizacion' => ArchivoContratoPieza::AUTORIZACION_PENDIENTE,
        ]);

        $this->avisarModificacion(
            $contrato->fresh(['proyecto', 'empresaGenera', 'empresaCliente']),
            $proveedor,
            $request->user()?->id
        );

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Plano del concepto cargado.',
            201
        );
    }

    public function destroyArchivo(
        Request $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ArchivoContratoPieza $archivo
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $archivo->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('El archivo no pertenece a este contrato.', null, 404);
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato ya no admite quitar archivos.', null, 422);
        }

        if ($archivo->esPlanoAutorizable()) {
            $planosCount = $contrato->archivos()
                ->whereIn('alcance', [
                    ArchivoContratoPieza::ALCANCE_PLANO,
                    ArchivoContratoPieza::ALCANCE_PLANO_CONCEPTO,
                ])
                ->count();

            if ($planosCount <= 1) {
                return $this->error('El contrato debe conservar al menos un plano.', null, 422);
            }
        }

        Storage::disk('public')->delete($archivo->ruta);
        $archivo->delete();

        $this->avisarModificacion(
            $contrato->fresh(['proyecto', 'empresaGenera', 'empresaCliente']),
            $proveedor,
            $request->user()?->id
        );

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Archivo eliminado.'
        );
    }

    public function updateArchivo(
        UpdateArchivoContratoPiezaRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ArchivoContratoPieza $archivo
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->visiblePara($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $archivo->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('El archivo no pertenece a este contrato.', null, 404);
        }

        if (! $contrato->puedeEditar()) {
            return $this->error('El contrato ya no admite editar archivos.', null, 422);
        }

        $titulo = trim((string) $request->validated('titulo'));
        $descripcion = trim((string) $request->validated('descripcion'));

        $archivo->update([
            'titulo' => $titulo !== '' ? $titulo : $archivo->nombre,
            'descripcion' => $descripcion !== '' ? $descripcion : null,
        ]);

        $this->avisarModificacion(
            $contrato->fresh(['proyecto', 'empresaGenera', 'empresaCliente']),
            $proveedor,
            $request->user()?->id
        );

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            'Archivo actualizado.'
        );
    }

    public function autorizarTipo(
        Request $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ContratoPiezaTipo $tipo
    ): JsonResponse {
        return $this->resolverAutorizacionTipo($request, $proveedor, $contrato, $tipo, true, null);
    }

    public function rechazarTipo(
        RechazarContratoPiezaRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ContratoPiezaTipo $tipo
    ): JsonResponse {
        return $this->resolverAutorizacionTipo(
            $request,
            $proveedor,
            $contrato,
            $tipo,
            false,
            (string) $request->validated('motivo')
        );
    }

    public function autorizarArchivo(
        Request $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ArchivoContratoPieza $archivo
    ): JsonResponse {
        return $this->resolverAutorizacionArchivo($request, $proveedor, $contrato, $archivo, true, null);
    }

    public function rechazarArchivo(
        RechazarContratoPiezaRequest $request,
        Proveedor $proveedor,
        Proyecto $proyecto,
        ContratoPieza $contrato,
        ArchivoContratoPieza $archivo
    ): JsonResponse {
        return $this->resolverAutorizacionArchivo(
            $request,
            $proveedor,
            $contrato,
            $archivo,
            false,
            (string) $request->validated('motivo')
        );
    }

    private function resolverAutorizacionTipo(
        Request $request,
        Proveedor $proveedor,
        ContratoPieza $contrato,
        ContratoPiezaTipo $tipo,
        bool $autoriza,
        ?string $motivo
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloCliente($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $tipo->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('El concepto no pertenece a este contrato.', null, 404);
        }

        if ($contrato->estado !== ContratoPieza::ESTADO_ENVIADO) {
            return $this->error('El contrato no está pendiente de autorización.', null, 422);
        }

        $tipo->update([
            'estado_autorizacion' => $autoriza
                ? ContratoPiezaTipo::AUTORIZACION_AUTORIZADO
                : ContratoPiezaTipo::AUTORIZACION_RECHAZADO,
            'autorizado_por_user_id' => $request->user()->id,
            'autorizado_en' => now(),
            'motivo_rechazo' => $autoriza ? null : $motivo,
        ]);

        $this->avisarSiContratoRespondido($contrato, $request->user()?->id);

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            $autoriza ? 'Concepto autorizado.' : 'Concepto rechazado.'
        );
    }

    private function resolverAutorizacionArchivo(
        Request $request,
        Proveedor $proveedor,
        ContratoPieza $contrato,
        ArchivoContratoPieza $archivo,
        bool $autoriza,
        ?string $motivo
    ): JsonResponse {
        if ($respuesta = $this->autorizarOperacion($request, $proveedor)) {
            return $respuesta;
        }

        if ($respuesta = $this->soloCliente($proveedor, $contrato)) {
            return $respuesta;
        }

        if ((int) $archivo->contrato_pieza_id !== (int) $contrato->id) {
            return $this->error('El archivo no pertenece a este contrato.', null, 404);
        }

        if (! $archivo->esPlanoAutorizable()) {
            return $this->error('Solo se autorizan los planos del contrato.', null, 422);
        }

        if ($contrato->estado !== ContratoPieza::ESTADO_ENVIADO) {
            return $this->error('El contrato no está pendiente de autorización.', null, 422);
        }

        $archivo->update([
            'estado_autorizacion' => $autoriza
                ? ArchivoContratoPieza::AUTORIZACION_AUTORIZADO
                : ArchivoContratoPieza::AUTORIZACION_RECHAZADO,
            'autorizado_por_user_id' => $request->user()->id,
            'autorizado_en' => now(),
            'motivo_rechazo' => $autoriza ? null : $motivo,
        ]);

        $this->avisarSiContratoRespondido($contrato, $request->user()?->id);

        return $this->success(
            new ContratoPiezaResource($contrato->fresh(ContratoPieza::eagerLodable())),
            $autoriza ? 'Plano autorizado.' : 'Plano rechazado.'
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
            return $this->error('Solo gerencia y supervisión pueden operar contratos de piezas.', null, 403);
        }

        return null;
    }

    private function requerirProyectoRuta(Request $request): ?JsonResponse
    {
        $proyecto = $this->proyectoDeRuta($request);
        if (! $proyecto) {
            return $this->error('El contrato debe operarse dentro de un proyecto.', null, 404);
        }

        if ($proyecto->estaDadoDeBaja()) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        return null;
    }

    private function proyectoDeRuta(Request $request): ?Proyecto
    {
        $proyecto = $request->route('proyecto');
        if ($proyecto instanceof Proyecto) {
            return $proyecto;
        }

        $id = (int) ($proyecto ?? 0);

        return $id > 0 ? Proyecto::query()->find($id) : null;
    }

    private function visiblePara(Proveedor $proveedor, ContratoPieza $contrato): ?JsonResponse
    {
        if ($respuesta = $this->asegurarProyectoDelContrato($contrato)) {
            return $respuesta;
        }

        $esGenerador = (int) $contrato->empresa_genera_id === (int) $proveedor->id;
        $esCliente = (int) $contrato->empresa_cliente_id === (int) $proveedor->id;

        if (! $esGenerador && ! $esCliente) {
            return $this->error('Contrato no encontrado.', null, 404);
        }

        if ($esCliente && ! $esGenerador && $contrato->estado === ContratoPieza::ESTADO_BORRADOR) {
            return $this->error('Contrato no encontrado.', null, 404);
        }

        return null;
    }

    private function soloQuienGenera(Proveedor $proveedor, ContratoPieza $contrato): ?JsonResponse
    {
        if ($respuesta = $this->asegurarProyectoDelContrato($contrato)) {
            return $respuesta;
        }

        if ((int) $contrato->empresa_genera_id !== (int) $proveedor->id) {
            return $this->error('Solo la empresa que generó el contrato puede modificarlo.', null, 403);
        }

        return null;
    }

    private function soloCliente(Proveedor $proveedor, ContratoPieza $contrato): ?JsonResponse
    {
        if ($respuesta = $this->asegurarProyectoDelContrato($contrato)) {
            return $respuesta;
        }

        if ((int) $contrato->empresa_cliente_id !== (int) $proveedor->id) {
            return $this->error('Solo la empresa cliente puede autorizar este contrato.', null, 403);
        }

        return null;
    }

    private function asegurarProyectoDelContrato(ContratoPieza $contrato): ?JsonResponse
    {
        $proyecto = $this->proyectoDeRuta(request());
        if (! $proyecto || (int) $contrato->proyecto_id !== (int) $proyecto->id) {
            return $this->error('Contrato no encontrado.', null, 404);
        }

        if ($proyecto->estaDadoDeBaja()) {
            return $this->error('Proyecto no encontrado.', null, 404);
        }

        return null;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    private function consultaSegmento(Proveedor $proveedor, string $segmento)
    {
        $query = ContratoPieza::query();

        if ($segmento === 'recibidos') {
            return $query
                ->where('empresa_cliente_id', $proveedor->id)
                ->where('estado', '!=', ContratoPieza::ESTADO_BORRADOR);
        }

        return $query->where('empresa_genera_id', $proveedor->id);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $segmento
     * @return array<string, int>
     */
    private function conteosSegmento(Proveedor $proveedor, $segmento, ?Proyecto $proyecto = null): array
    {
        $proyectoId = (int) ($proyecto?->id ?? 0);
        $generados = ContratoPieza::query()->where('empresa_genera_id', $proveedor->id);
        $recibidos = ContratoPieza::query()
            ->where('empresa_cliente_id', $proveedor->id)
            ->where('estado', '!=', ContratoPieza::ESTADO_BORRADOR);

        if ($proyectoId > 0) {
            $generados->where('proyecto_id', $proyectoId);
            $recibidos->where('proyecto_id', $proyectoId);
        }

        return [
            'generados' => $generados->count(),
            'recibidos' => $recibidos->count(),
            'borrador' => (clone $segmento)->where('estado', ContratoPieza::ESTADO_BORRADOR)->count(),
            'enviado' => (clone $segmento)->where('estado', ContratoPieza::ESTADO_ENVIADO)->count(),
            'autorizado' => (clone $segmento)->where('estado', ContratoPieza::ESTADO_AUTORIZADO)->count(),
            'requiere_cambios' => (clone $segmento)->where('estado', ContratoPieza::ESTADO_REQUIERE_CAMBIOS)->count(),
            'completado' => (clone $segmento)->where('estado', ContratoPieza::ESTADO_COMPLETADO)->count(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $terminos
     * @return array<string, mixed>|null
     */
    private function normalizarTerminos(mixed $terminos): ?array
    {
        if (! is_array($terminos) || empty($terminos['activo'])) {
            return null;
        }

        $observaciones = [];
        foreach ((array) ($terminos['observaciones'] ?? []) as $texto) {
            $linea = trim((string) $texto);
            if ($linea !== '') {
                $observaciones[] = $linea;
            }
        }

        $diasEntrega = isset($terminos['tiempo_entrega_dias']) ? (int) $terminos['tiempo_entrega_dias'] : 0;
        $diasGarantia = isset($terminos['garantia_dias']) ? (int) $terminos['garantia_dias'] : 0;

        $normalizado = [
            'activo' => true,
            'tiempo_entrega_activo' => (bool) ($terminos['tiempo_entrega_activo'] ?? false),
            'tiempo_entrega_dias' => $diasEntrega > 0 ? $diasEntrega : null,
            'inicio_autorizacion_activo' => (bool) ($terminos['inicio_autorizacion_activo'] ?? false),
            'planos_activo' => (bool) ($terminos['planos_activo'] ?? false),
            'cambios_activo' => (bool) ($terminos['cambios_activo'] ?? false),
            'alcance_activo' => (bool) ($terminos['alcance_activo'] ?? false),
            'garantia_activo' => (bool) ($terminos['garantia_activo'] ?? false),
            'garantia_dias' => $diasGarantia > 0 ? $diasGarantia : null,
            'observaciones' => array_slice($observaciones, 0, 4),
        ];

        $tieneContenido = $normalizado['tiempo_entrega_activo']
            || $normalizado['inicio_autorizacion_activo']
            || $normalizado['planos_activo']
            || $normalizado['cambios_activo']
            || $normalizado['alcance_activo']
            || $normalizado['garantia_activo']
            || $normalizado['observaciones'] !== [];

        return $tieneContenido ? $normalizado : null;
    }

    private function avisarEmpresaCliente(ContratoPieza $contrato): void
    {
        $destinoId = (int) $contrato->empresa_cliente_id;

        ProyectoAviso::enviar(
            $destinoId,
            null,
            fn () => new ContratoPiezaEnviadoNotification($contrato),
            ['contrato_pieza_id' => $contrato->id],
            'Contrato enviado sin destinatarios para el push.',
            'No se pudo avisar el contrato de piezas.'
        );
    }

    private function avisarSiContratoRespondido(ContratoPieza $contrato, ?int $usuarioDecideId): void
    {
        $this->generacion->recalcularEstado($contrato);
        $contrato->refresh();

        if (! in_array($contrato->estado, [
            ContratoPieza::ESTADO_AUTORIZADO,
            ContratoPieza::ESTADO_REQUIERE_CAMBIOS,
        ], true)) {
            return;
        }

        $contrato->load(['proyecto', 'empresaGenera', 'empresaCliente']);
        $destinoId = (int) $contrato->empresa_genera_id;

        ProyectoAviso::enviar(
            $destinoId,
            $usuarioDecideId,
            fn () => new ContratoPiezaRespuestaNotification($contrato),
            [
                'contrato_pieza_id' => $contrato->id,
                'estado' => $contrato->estado,
            ],
            'Respuesta de contrato sin destinatarios para el push.',
            'No se pudo avisar la respuesta del contrato.'
        );
    }

    private function avisarModificacion(ContratoPieza $contrato, Proveedor $empresaModifica, ?int $usuarioEditaId): void
    {
        if ($contrato->estado === ContratoPieza::ESTADO_BORRADOR) {
            return;
        }

        $destinoId = (int) $empresaModifica->id === (int) $contrato->empresa_genera_id
            ? (int) $contrato->empresa_cliente_id
            : (int) $contrato->empresa_genera_id;

        if ($destinoId < 1 || $destinoId === (int) $empresaModifica->id) {
            return;
        }

        ProyectoAviso::enviar(
            $destinoId,
            $usuarioEditaId,
            fn () => new ContratoPiezaModificadoNotification($contrato, $empresaModifica, $destinoId),
            [
                'contrato_pieza_id' => $contrato->id,
                'empresa_modifica_id' => $empresaModifica->id,
            ],
            'Contrato modificado sin destinatarios para el push.',
            'No se pudo avisar la modificación del contrato.'
        );
    }
}
