<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->unsignedInteger('cantidad')->default(1)->after('clave_base');
            $table->string('unidad_medida', 40)->default('Pieza')->after('cantidad');
        });

        // Backfill: cantidad ≈ kits distintos × piezas_por_kit (aproximación desde piezas generadas).
        $tipos = DB::table('contrato_pieza_tipos')->select('id', 'piezas_por_kit')->get();
        foreach ($tipos as $tipo) {
            $piezas = (int) DB::table('piezas_contrato')
                ->where('contrato_pieza_tipo_id', $tipo->id)
                ->count();
            $cantidad = $piezas > 0 ? $piezas : max(1, (int) ($tipo->piezas_por_kit ?? 1));
            DB::table('contrato_pieza_tipos')->where('id', $tipo->id)->update([
                'cantidad' => $cantidad,
                'unidad_medida' => 'Pieza',
            ]);
        }

        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->dropColumn(['piezas_por_kit', 'prefijo_serie']);
        });
    }

    public function down(): void
    {
        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->unsignedTinyInteger('piezas_por_kit')->default(1)->after('clave_base');
            $table->string('prefijo_serie', 40)->default('sjs')->after('piezas_por_kit');
        });

        $tipos = DB::table('contrato_pieza_tipos')->select('id', 'cantidad')->get();
        foreach ($tipos as $tipo) {
            DB::table('contrato_pieza_tipos')->where('id', $tipo->id)->update([
                'piezas_por_kit' => min(99, max(1, (int) $tipo->cantidad)),
                'prefijo_serie' => 'sjs',
            ]);
        }

        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->dropColumn(['cantidad', 'unidad_medida']);
        });
    }
};
