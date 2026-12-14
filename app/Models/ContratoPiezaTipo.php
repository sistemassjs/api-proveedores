<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContratoPiezaTipo extends BaseModel
{
    protected $table = 'contrato_pieza_tipos';

    public const AUTORIZACION_PENDIENTE = 'pendiente';

    public const AUTORIZACION_AUTORIZADO = 'autorizado';

    public const AUTORIZACION_RECHAZADO = 'rechazado';

    protected $fillable = [
        'contrato_pieza_id',
        'orden',
        'nombre',
        'clave_base',
        'piezas_por_kit',
        'prefijo_serie',
        'estado_autorizacion',
        'autorizado_por_user_id',
        'autorizado_en',
        'motivo_rechazo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'piezas_por_kit' => 'integer',
        'autorizado_en' => 'datetime',
        'contrato_pieza_id' => 'integer',
        'autorizado_por_user_id' => 'integer',
    ];

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(ContratoPieza::class, 'contrato_pieza_id');
    }

    public function piezas(): HasMany
    {
        return $this->hasMany(PiezaContrato::class, 'contrato_pieza_tipo_id')->orderBy('orden');
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por_user_id');
    }
}
