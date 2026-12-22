<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PiezaTerminada extends BaseModel
{
    protected $table = 'piezas_terminadas';

    protected $fillable = [
        'proyecto_id',
        'contrato_pieza_id',
        'foto_nombre',
        'foto_ruta',
        'lat',
        'lng',
        'registrado_por_user_id',
        'empresa_registro_id',
    ];

    protected $casts = [
        'proyecto_id' => 'integer',
        'contrato_pieza_id' => 'integer',
        'lat' => 'float',
        'lng' => 'float',
        'registrado_por_user_id' => 'integer',
        'empresa_registro_id' => 'integer',
    ];

    public static function eagerLodable(): array
    {
        return [
            'contrato:id,nombre,folio,proyecto_id,empresa_genera_id,empresa_cliente_id,estado',
            'registradoPor:id,name',
            'empresaRegistro:id,nombre_comercial,razon_social',
        ];
    }

    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function contrato(): BelongsTo
    {
        return $this->belongsTo(ContratoPieza::class, 'contrato_pieza_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por_user_id');
    }

    public function empresaRegistro(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'empresa_registro_id');
    }
}
