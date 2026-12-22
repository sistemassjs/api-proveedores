<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::connection(self::CONNECTION)->table('proyectos', function (Blueprint $table) {
            $table->decimal('direccion_obra_lat', 10, 7)->nullable()->after('direccion_obra');
            $table->decimal('direccion_obra_lng', 10, 7)->nullable()->after('direccion_obra_lat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection(self::CONNECTION)->table('proyectos', function (Blueprint $table) {
            $table->dropColumn([
                'direccion_obra_lat',
                'direccion_obra_lng',
            ]);
        });
    }
};
