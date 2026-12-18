<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends BaseModel
{
    protected $table = 'proyectos';

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_CERRADO = 'cerrado';

    public const ESTADOS = [
        self::ESTADO_ACTIVO,
        self::ESTADO_CERRADO,
    ];

    protected $fillable = [
        'empresa_crea_id',
        'nombre',
        'descripcion',
        'estado',
        'plazo_estimado',
        'creado_por_user_id',
    ];

    protected $casts = [
        'empresa_crea_id' => 'integer',
        'creado_por_user_id' => 'integer',
        'plazo_estimado' => 'date',
    ];

    protected static $filters = [
        'search' => 'Search',
        'estado' => 'Estado',
    ];

    public static function eagerLodable(): array
    {
        return [
            'empresaCrea:id,nombre_comercial,razon_social',
            'empresas.proveedor:id,nombre_comercial,razon_social',
        ];
    }

    public static function eagerListado(): array
    {
        return [
            'empresaCrea:id,nombre_comercial,razon_social',
            'empresas.proveedor:id,nombre_comercial,razon_social',
        ];
    }

    public function empresaCrea(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'empresa_crea_id');
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_user_id');
    }

    public function empresas(): HasMany
    {
        return $this->hasMany(ProyectoEmpresa::class);
    }

    public function contratosPieza(): HasMany
    {
        return $this->hasMany(ContratoPieza::class, 'proyecto_id');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Proyecto>  $query
     * @return \Illuminate\Database\Eloquent\Builder<Proyecto>
     */
    public function filterBySearch($query, $value)
    {
        $term = trim((string) $value);

        return $query->where('nombre', 'like', '%'.$term.'%');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Proyecto>  $query
     * @return \Illuminate\Database\Eloquent\Builder<Proyecto>
     */
    public function filterByEstado($query, $value)
    {
        return $query->where('estado', $value);
    }

    /**
     * Proyectos donde la empresa es creadora o participante.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<Proyecto>  $query
     * @return \Illuminate\Database\Eloquent\Builder<Proyecto>
     */
    public function scopeParaEmpresa($query, int $proveedorId)
    {
        return $query->where(function ($q) use ($proveedorId) {
            $q->where('empresa_crea_id', $proveedorId)
                ->orWhereHas('empresas', function ($eq) use ($proveedorId) {
                    $eq->where('proveedor_id', $proveedorId);
                });
        });
    }
}
