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
        Schema::create('contrato_pieza_versiones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_pieza_id')->constrained('contratos_pieza')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('accion', 64);
            $table->string('estado', 32);
            $table->json('contenido');
            $table->foreignId('empresa_id')->nullable()->constrained('proveedores')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['contrato_pieza_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contrato_pieza_versiones');
    }
};
