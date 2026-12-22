<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->text('especificaciones_fabricacion')->nullable()->after('unidad_medida');
            $table->text('especificaciones_control_calidad')->nullable()->after('especificaciones_fabricacion');
        });

        Schema::table('archivos_contrato_pieza', function (Blueprint $table) {
            $table->foreignId('contrato_pieza_tipo_id')
                ->nullable()
                ->after('pieza_contrato_id')
                ->constrained('contrato_pieza_tipos')
                ->cascadeOnDelete();
        });

        $tipoPorPieza = DB::table('piezas_contrato')->pluck('contrato_pieza_tipo_id', 'id');

        DB::table('archivos_contrato_pieza')
            ->where('alcance', 'plano_pieza')
            ->whereNotNull('pieza_contrato_id')
            ->orderBy('id')
            ->each(function ($archivo) use ($tipoPorPieza): void {
                $tipoId = $tipoPorPieza[$archivo->pieza_contrato_id] ?? null;
                if (! $tipoId) {
                    return;
                }

                DB::table('archivos_contrato_pieza')
                    ->where('id', $archivo->id)
                    ->update([
                        'contrato_pieza_tipo_id' => $tipoId,
                        'pieza_contrato_id' => null,
                        'alcance' => 'plano_concepto',
                        'estado_autorizacion' => $archivo->estado_autorizacion ?: 'pendiente',
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('archivos_contrato_pieza', function (Blueprint $table) {
            $table->dropConstrainedForeignId('contrato_pieza_tipo_id');
        });

        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->dropColumn([
                'especificaciones_fabricacion',
                'especificaciones_control_calidad',
            ]);
        });
    }
};
