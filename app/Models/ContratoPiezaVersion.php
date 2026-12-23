<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContratoPiezaVersion extends BaseModel
{
    protected $table = 'contrato_pieza_versiones';

    protected $fillable = [
        'contrato_pieza_id',
        'version',
        'accion',
        'estado',
        'contenido',
        'empresa_id',
        'user_id',
    ];

    protected $casts = [
        'contrato_pieza_id' => 'integer',
        'version' => 'integer',
        'contenido' => 'array',
        'empresa_id' => 'integer',
        'user_id' => 'integer',
    ];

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
