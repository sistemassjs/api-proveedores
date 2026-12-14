<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PiezaContrato extends BaseModel
{
    protected $table = 'piezas_contrato';

    protected $fillable = [
        'contrato_pieza_id',
        'contrato_pieza_tipo_id',
        'orden',
        'numero_kit',
        'consecutivo',
        'clave',
        'serie',
    ];

    protected $casts = [
        'orden' => 'integer',
        'numero_kit' => 'integer',
        'consecutivo' => 'integer',
        'contrato_pieza_id' => 'integer',
        'contrato_pieza_tipo_id' => 'integer',
    ];

    protected static $filters = [
        'contrato_pieza_id' => 'ContratoPiezaId',
        'contrato_pieza_tipo_id' => 'ContratoPiezaTipoId',
        'numero_kit' => 'NumeroKit',
        'serie' => 'Serie',
    ];

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(ContratoPieza::class, 'contrato_pieza_id');
    }

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(ContratoPiezaTipo::class, 'contrato_pieza_tipo_id');
    }

    public function archivos(): HasMany
    {
        return $this->hasMany(ArchivoContratoPieza::class, 'pieza_contrato_id');
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<PiezaContrato>  $query
     * @return \Illuminate\Database\Eloquent\Builder<PiezaContrato>
     */
    public function filterByContratoPiezaId($query, $value)
    {
        return $query->where('contrato_pieza_id', (int) $value);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<PiezaContrato>  $query
     * @return \Illuminate\Database\Eloquent\Builder<PiezaContrato>
     */
    public function filterByContratoPiezaTipoId($query, $value)
    {
        return $query->where('contrato_pieza_tipo_id', (int) $value);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<PiezaContrato>  $query
     * @return \Illuminate\Database\Eloquent\Builder<PiezaContrato>
     */
    public function filterByNumeroKit($query, $value)
    {
        return $query->where('numero_kit', (int) $value);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<PiezaContrato>  $query
     * @return \Illuminate\Database\Eloquent\Builder<PiezaContrato>
     */
    public function filterBySerie($query, $value)
    {
        return $query->where('serie', $value);
    }
}
