<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchivoContratoPieza extends BaseModel
{
    protected $table = 'archivos_contrato_pieza';

    public const ALCANCE_PLANO = 'plano';

    public const ALCANCE_FOTO = 'foto';

    public const ALCANCE_PLANO_PIEZA = 'plano_pieza';

    public const ALCANCE_PLANO_CONCEPTO = 'plano_concepto';

    public const ALCANCE_ANEXO_CONCEPTO = 'anexo_concepto';

    public const AUTORIZACION_PENDIENTE = 'pendiente';

    public const AUTORIZACION_AUTORIZADO = 'autorizado';

    public const AUTORIZACION_RECHAZADO = 'rechazado';

    protected $fillable = [
        'contrato_pieza_id',
        'pieza_contrato_id',
        'contrato_pieza_tipo_id',
        'alcance',
        'nombre',
        'titulo',
        'descripcion',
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
        'contrato_pieza_tipo_id' => 'integer',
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

    public function tipo(): BelongsTo
    {
        return $this->belongsTo(ContratoPiezaTipo::class, 'contrato_pieza_tipo_id');
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por_user_id');
    }

    public function esPlanoDeContrato(): bool
    {
        return $this->alcance === self::ALCANCE_PLANO;
    }

    public function esPlanoAutorizable(): bool
    {
        return in_array($this->alcance, [self::ALCANCE_PLANO, self::ALCANCE_PLANO_CONCEPTO], true);
    }
}
