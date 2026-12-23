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
        Schema::create('proyecto_acciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('contrato_pieza_id')->nullable()->constrained('contratos_pieza')->nullOnDelete();
            $table->foreignId('pieza_terminada_id')->nullable()->constrained('piezas_terminadas')->nullOnDelete();
            $table->foreignId('empresa_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 64);
            $table->string('detalle', 500)->nullable();
            $table->timestamps();

            $table->index(['proyecto_id', 'id']);
            $table->index(['contrato_pieza_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proyecto_acciones');
    }
};
