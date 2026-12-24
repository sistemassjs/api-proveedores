<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContratoPieza extends BaseModel
{
    protected $table = 'contratos_pieza';

    public const ESTADO_BORRADOR = 'borrador';

    public const ESTADO_ENVIADO = 'enviado';

    public const ESTADO_AUTORIZADO = 'autorizado';

    public const ESTADO_REQUIERE_CAMBIOS = 'requiere_cambios';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADOS = [
        self::ESTADO_BORRADOR,
        self::ESTADO_ENVIADO,
        self::ESTADO_AUTORIZADO,
        self::ESTADO_REQUIERE_CAMBIOS,
        self::ESTADO_COMPLETADO,
    ];

    protected $fillable = [
        'uuid',
        'nombre',
        'folio',
        'folio_interno_genera',
        'folio_interno_cliente',
        'proyecto_id',
        'empresa_genera_id',
        'empresa_cliente_id',
        'descripcion',
        'direccion',
        'direccion_lat',
        'direccion_lng',
        'plazo_estimado',
        'terminos',
        'datos_partes',
        'estado',
        'creado_por_user_id',
    ];

    protected $casts = [
        'plazo_estimado' => 'date',
        'direccion_lat' => 'float',
        'direccion_lng' => 'float',
        'terminos' => 'array',
        'datos_partes' => 'array',
        'folio' => 'integer',
        'proyecto_id' => 'integer',
        'empresa_genera_id' => 'integer',
        'empresa_cliente_id' => 'integer',
        'creado_por_user_id' => 'integer',
    ];

    protected static $filters = [
        'search' => 'Search',
        'estado' => 'Estado',
        'empresa_genera_id' => 'EmpresaGeneraId',
        'empresa_cliente_id' => 'EmpresaClienteId',
        'plazo_desde' => 'PlazoDesde',
        'plazo_hasta' => 'PlazoHasta',
    ];

    public static function eagerLodable(): array
    {
        return [
            'proyecto:id,nombre,estado,fecha_inicio,direccion_obra,direccion_obra_lat,direccion_obra_lng',
            'empresaGenera:id,nombre_comercial,razon_social,logo,rfc,email,telefono_codigo_pais,telefono,direccion_empresa,contacto_nombre,contacto_cargo,contacto_telefono,contacto_correo',
            'empresaCliente:id,nombre_comercial,razon_social,logo,rfc,email,telefono_codigo_pais,telefono,direccion_empresa,contacto_nombre,contacto_cargo,contacto_telefono,contacto_correo',
            'tipos.autorizadoPor:id,name',
            'tipos.archivos.autorizadoPor:id,name',
            'archivos.autorizadoPor:id,name',
        ];
    }

    public static function eagerListado(): array
    {
        return [
            'proyecto:id,nombre,estado',
            'empresaGenera:id,nombre_comercial,razon_social',
            'empresaCliente:id,nombre_comercial,razon_social',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function empresaGenera(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'empresa_genera_id');
    }

    public function empresaCliente(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'empresa_cliente_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_user_id');
    }

    public function tipos(): HasMany
    {
        return $this->hasMany(ContratoPiezaTipo::class)->orderBy('orden');
    }

    public function piezas(): HasMany
    {
        return $this->hasMany(PiezaContrato::class)->orderBy('orden');
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(ArchivoContratoPieza::class);
    }

    public function piezasTerminadas(): HasMany
    {
        return $this->hasMany(PiezaTerminada::class, 'contrato_pieza_id');
    }

    public function versiones(): HasMany
    {
        return $this->hasMany(ContratoPiezaVersion::class, 'contrato_pieza_id')->orderBy('version');
    }

    public function acciones(): HasMany
    {
        return $this->hasMany(ProyectoAccion::class, 'contrato_pieza_id')->orderByDesc('id');
    }

    public function puedeEditar(): bool
    {
        return true;
    }

    public function puedeEnviar(): bool
    {
        return in_array($this->estado, [self::ESTADO_BORRADOR, self::ESTADO_REQUIERE_CAMBIOS], true);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterBySearch($query, $value)
    {
        $term = trim((string) $value);
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($q) use ($term) {
            $q->where('nombre', 'like', '%'.$term.'%')
                ->orWhere('descripcion', 'like', '%'.$term.'%')
                ->orWhere('folio', 'like', '%'.$term.'%')
                ->orWhereHas('proyecto', function ($pq) use ($term) {
                    $pq->where('nombre', 'like', '%'.$term.'%');
                });
        });
    }

    /**
     * Siguiente folio consecutivo del proyecto (bloqueo de fila en transacción).
     */
    public static function siguienteFolio(int $proyectoId): int
    {
        $max = (int) static::query()
            ->where('proyecto_id', $proyectoId)
            ->lockForUpdate()
            ->max('folio');

        return $max + 1;
    }

    public function folioEtiqueta(): string
    {
        return 'CTR-'.str_pad((string) (int) $this->folio, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterByEstado($query, $value)
    {
        return $query->where('estado', $value);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterByPlazoDesde($query, $value)
    {
        $fecha = $this->fechaFiltro($value);

        return $fecha ? $query->whereDate('plazo_estimado', '>=', $fecha) : $query;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterByPlazoHasta($query, $value)
    {
        $fecha = $this->fechaFiltro($value);

        return $fecha ? $query->whereDate('plazo_estimado', '<=', $fecha) : $query;
    }

    private function fechaFiltro(mixed $value): ?string
    {
        $fecha = trim((string) $value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1 ? $fecha : null;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterByEmpresaGeneraId($query, $value)
    {
        return $query->where('empresa_genera_id', (int) $value);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<ContratoPieza>  $query
     * @return \Illuminate\Database\Eloquent\Builder<ContratoPieza>
     */
    public function filterByEmpresaClienteId($query, $value)
    {
        return $query->where('empresa_cliente_id', (int) $value);
    }

    /**
     * @return array{contratadas: int, terminadas: int, pendientes: int, por_tipo: list<array<string, mixed>>}
     */
    public function avance(): array
    {
        $terminadas = $this->terminadasRegistradas();

        if (! $this->relationLoaded('tipos')) {
            $total = (int) ($this->cantidad_fabricar ?? $this->tipos_sum_cantidad ?? 0);

            return [
                'contratadas' => $total,
                'terminadas' => $terminadas,
                'pendientes' => max(0, $total - $terminadas),
                'por_tipo' => [],
            ];
        }

        $porTipo = $this->tipos->map(function (ContratoPiezaTipo $tipo) {
            $cantidad = (int) $tipo->cantidad;

            return [
                'id' => $tipo->id,
                'nombre' => $tipo->nombre,
                'contratadas' => $cantidad,
                'terminadas' => 0,
                'pendientes' => $cantidad,
                'paquetes' => [],
            ];
        })->values();

        $total = (int) $porTipo->sum('contratadas');

        return [
            'contratadas' => $total,
            'terminadas' => $terminadas,
            'pendientes' => max(0, $total - $terminadas),
            'por_tipo' => $porTipo->all(),
        ];
    }

    private function terminadasRegistradas(): int
    {
        if (array_key_exists('piezas_terminadas_count', $this->attributes)) {
            return (int) $this->piezas_terminadas_count;
        }

        if ($this->relationLoaded('piezasTerminadas')) {
            return $this->piezasTerminadas->count();
        }

        return $this->piezasTerminadas()->count();
    }
}
