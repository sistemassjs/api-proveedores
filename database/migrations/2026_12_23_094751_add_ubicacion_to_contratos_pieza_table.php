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
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->string('direccion', 500)->nullable()->after('descripcion');
            $table->decimal('direccion_lat', 10, 7)->nullable()->after('direccion');
            $table->decimal('direccion_lng', 10, 7)->nullable()->after('direccion_lat');
        });

        DB::statement(
            'update contratos_pieza as c
            inner join proyectos as p on p.id = c.proyecto_id
            set c.direccion = p.direccion_obra,
                c.direccion_lat = p.direccion_obra_lat,
                c.direccion_lng = p.direccion_obra_lng'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropColumn(['direccion', 'direccion_lat', 'direccion_lng']);
        });
    }
};
