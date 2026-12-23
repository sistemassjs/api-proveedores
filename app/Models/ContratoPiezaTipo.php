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
        'cantidad',
        'unidad_medida',
        'material',
        'especificaciones_fabricacion',
        'acabado',
        'caracteristicas_adicionales',
        'especificaciones_control_calidad',
        'estado_autorizacion',
        'autorizado_por_user_id',
        'autorizado_en',
        'motivo_rechazo',
    ];

    protected $casts = [
        'orden' => 'integer',
        'cantidad' => 'integer',
        'caracteristicas_adicionales' => 'array',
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

    public function archivos(): HasMany
    {
        return $this->hasMany(ArchivoContratoPieza::class, 'contrato_pieza_tipo_id');
    }

    public function autorizadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por_user_id');
    }

    /**
     * @return list<array{nombre: string, valor: string}>
     */
    public function caracteristicasAdicionales(): array
    {
        $items = is_array($this->caracteristicas_adicionales) ? $this->caracteristicas_adicionales : [];
        $normalizadas = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $nombre = trim((string) ($item['nombre'] ?? ''));
            $valor = trim((string) ($item['valor'] ?? ''));
            if ($nombre === '' || $valor === '') {
                continue;
            }
            $normalizadas[] = [
                'nombre' => $nombre,
                'valor' => $valor,
            ];
        }

        return $normalizadas;
    }
}
