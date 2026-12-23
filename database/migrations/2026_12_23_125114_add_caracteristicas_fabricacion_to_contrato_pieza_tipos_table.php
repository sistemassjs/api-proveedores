<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->string('material', 500)->nullable()->after('unidad_medida');
            $table->string('acabado', 500)->nullable()->after('especificaciones_fabricacion');
            $table->json('caracteristicas_adicionales')->nullable()->after('acabado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contrato_pieza_tipos', function (Blueprint $table) {
            $table->dropColumn([
                'material',
                'acabado',
                'caracteristicas_adicionales',
            ]);
        });
    }
};
