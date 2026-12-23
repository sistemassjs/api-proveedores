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
        'folio',
        'nombre',
        'clave',
        'descripcion',
        'notas_internas',
        'estado',
        'plazo_estimado',
        'fecha_inicio',
        'direccion_obra',
        'direccion_obra_lat',
        'direccion_obra_lng',
        'creado_por_user_id',
    ];

    protected $casts = [
        'empresa_crea_id' => 'integer',
        'folio' => 'integer',
        'creado_por_user_id' => 'integer',
        'plazo_estimado' => 'date',
        'fecha_inicio' => 'date',
        'direccion_obra_lat' => 'float',
        'direccion_obra_lng' => 'float',
    ];

    protected static $filters = [
        'search' => 'Search',
        'estado' => 'Estado',
    ];

    public static function eagerLodable(): array
    {
        return [
            'empresaCrea:id,nombre_comercial,razon_social',
            'empresas.proveedor:id,nombre_comercial,razon_social,logo,rfc,email,telefono_codigo_pais,telefono,direccion_empresa,contacto_nombre,contacto_cargo,contacto_telefono,contacto_correo',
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

    public function contratosAbiertos(): HasMany
    {
        return $this->contratosPieza()->where('estado', '!=', ContratoPieza::ESTADO_COMPLETADO);
    }

    public function estaDadoDeBaja(): bool
    {
        return $this->estado === self::ESTADO_CERRADO;
    }

    public function piezasTerminadas(): HasMany
    {
        return $this->hasMany(PiezaTerminada::class, 'proyecto_id');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Proyecto>  $query
     * @return \Illuminate\Database\Eloquent\Builder<Proyecto>
     */
    public function filterBySearch($query, $value)
    {
        $term = trim((string) $value);

        return $query->where(function ($q) use ($term) {
            $q->where('nombre', 'like', '%'.$term.'%')
                ->orWhere('clave', 'like', '%'.$term.'%')
                ->orWhere('folio', 'like', '%'.$term.'%')
                ->orWhere('direccion_obra', 'like', '%'.$term.'%');
        });
    }

    /**
     * Siguiente folio consecutivo de la empresa creadora (bloqueo de fila en transacción).
     */
    public static function siguienteFolio(int $empresaCreaId): int
    {
        $max = (int) static::query()
            ->where('empresa_crea_id', $empresaCreaId)
            ->lockForUpdate()
            ->max('folio');

        return $max + 1;
    }

    public function folioEtiqueta(): string
    {
        $folio = (int) ($this->folio ?? 0);

        return 'PRY-'.str_pad((string) $folio, 3, '0', STR_PAD_LEFT);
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
