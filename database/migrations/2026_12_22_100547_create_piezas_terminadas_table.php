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
        Schema::connection(self::CONNECTION)->create('piezas_terminadas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->restrictOnDelete();
            $table->foreignId('contrato_pieza_id')->constrained('contratos_pieza')->restrictOnDelete();
            $table->string('foto_nombre', 255);
            $table->string('foto_ruta', 500);
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->foreignId('registrado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('empresa_registro_id')->constrained('proveedores')->restrictOnDelete();
            $table->timestamps();

            $table->index(['proyecto_id', 'contrato_pieza_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection(self::CONNECTION)->dropIfExists('piezas_terminadas');
    }
};
