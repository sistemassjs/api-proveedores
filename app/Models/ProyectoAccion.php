<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProyectoAccion extends BaseModel
{
    protected $table = 'proyecto_acciones';

    protected $fillable = [
        'proyecto_id',
        'contrato_pieza_id',
        'pieza_terminada_id',
        'empresa_id',
        'user_id',
        'accion',
        'detalle',
    ];

    protected $casts = [
        'proyecto_id' => 'integer',
        'contrato_pieza_id' => 'integer',
        'pieza_terminada_id' => 'integer',
        'empresa_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(ContratoPieza::class, 'contrato_pieza_id');
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'empresa_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
