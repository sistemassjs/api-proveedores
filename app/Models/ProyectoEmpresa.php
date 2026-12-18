<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProyectoEmpresa extends BaseModel
{
    protected $table = 'proyecto_empresas';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_ACEPTADO = 'aceptado';

    public const ESTADO_RECHAZADO = 'rechazado';

    public const ESTADOS = [
        self::ESTADO_PENDIENTE,
        self::ESTADO_ACEPTADO,
        self::ESTADO_RECHAZADO,
    ];

    protected $fillable = [
        'proyecto_id',
        'proveedor_id',
        'estado',
        'invitado_en',
        'respondido_en',
    ];

    protected $casts = [
        'proyecto_id' => 'integer',
        'proveedor_id' => 'integer',
        'invitado_en' => 'datetime',
        'respondido_en' => 'datetime',
    ];

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class);
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function estaAceptado(): bool
    {
        return $this->estado === self::ESTADO_ACEPTADO;
    }
}
