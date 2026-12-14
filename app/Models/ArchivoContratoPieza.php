<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchivoContratoPieza extends BaseModel
{
    protected $table = 'archivos_contrato_pieza';

    public const ALCANCE_PLANO = 'plano';

    public const ALCANCE_FOTO = 'foto';

    public const ALCANCE_PLANO_PIEZA = 'plano_pieza';

    public const AUTORIZACION_PENDIENTE = 'pendiente';

    public const AUTORIZACION_AUTORIZADO = 'autorizado';

    public const AUTORIZACION_RECHAZADO = 'rechazado';

    protected $fillable = [
        'contrato_pieza_id',
        'pieza_contrato_id',
        'alcance',
        'nombre',
        'ruta',
        'estado_autorizacion',
        'autorizado_por_user_id',
        'autorizado_en',
        'motivo_rechazo',
    ];

    protected $casts = [
        'autorizado_en' => 'datetime',
        'contrato_pieza_id' => 'integer',
        'pieza_contrato_id' => 'integer',
        'autorizado_por_user_id' => 'integer',
    ];

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(ContratoPieza::class, 'contrato_pieza_id');
    }

    public function pieza(): BelongsTo
    {
        return $this->belongsTo(PiezaContrato::class, 'pieza_contrato_id');
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por_user_id');
    }

    public function esPlanoDeContrato(): bool
    {
        return $this->alcance === self::ALCANCE_PLANO;
    }
}
