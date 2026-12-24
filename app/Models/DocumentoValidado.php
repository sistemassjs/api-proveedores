<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoValidado extends BaseModel
{
    public const ESTATUS_VALIDO = 'valido';

    public const ESTATUS_REVOCADO = 'revocado';

    protected $table = 'documentos_validados';

    protected $fillable = [
        'proveedor_id',
        'token',
        'titulo',
        'folio',
        'tipo',
        'empresa_nombre',
        'empresa_datos',
        'destinatario',
        'fecha_documento',
        'lugar',
        'estatus',
        'archivo_nombre',
        'archivo_ruta',
        'archivo_mime',
        'created_by_user_id',
    ];

    protected $casts = [
        'proveedor_id' => 'integer',
        'created_by_user_id' => 'integer',
        'fecha_documento' => 'date',
        'empresa_datos' => 'array',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected static $filters = [
        'search' => 'Search',
    ];

    public function filterBySearch($query, string $value)
    {
        $term = trim($value);
        if ($term === '') {
            return $query;
        }

        return $query->where(function ($inner) use ($term) {
            $inner->where('titulo', 'like', '%'.$term.'%')
                ->orWhere('archivo_nombre', 'like', '%'.$term.'%')
                ->orWhere('folio', 'like', '%'.$term.'%');
        });
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function estaValido(): bool
    {
        return $this->estatus === self::ESTATUS_VALIDO;
    }

    public function tienePdf(): bool
    {
        return filled($this->archivo_ruta);
    }
}
