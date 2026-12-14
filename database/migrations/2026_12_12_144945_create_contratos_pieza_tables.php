<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos_pieza', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_genera_id')->constrained('proveedores')->restrictOnDelete();
            $table->foreignId('empresa_cliente_id')->constrained('proveedores')->restrictOnDelete();
            $table->string('proyecto', 160);
            $table->date('plazo_estimado')->nullable();
            $table->string('estado', 32)->default('borrador');
            $table->foreignId('creado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('estado');
            $table->index('empresa_genera_id');
            $table->index('empresa_cliente_id');
        });

        Schema::create('contrato_pieza_tipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_pieza_id')->constrained('contratos_pieza')->cascadeOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->string('nombre', 160);
            $table->string('clave_base', 80);
            $table->unsignedTinyInteger('piezas_por_kit');
            $table->string('prefijo_serie', 40);
            $table->string('estado_autorizacion', 32)->default('pendiente');
            $table->foreignId('autorizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('autorizado_en')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->timestamps();

            $table->index(['contrato_pieza_id', 'orden']);
        });

        Schema::create('piezas_contrato', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_pieza_id')->constrained('contratos_pieza')->cascadeOnDelete();
            $table->foreignId('contrato_pieza_tipo_id')->constrained('contrato_pieza_tipos')->cascadeOnDelete();
            $table->unsignedInteger('orden')->default(0);
            $table->unsignedInteger('numero_kit');
            $table->unsignedTinyInteger('consecutivo');
            $table->string('clave', 90);
            $table->string('serie', 80);
            $table->timestamps();

            $table->unique(['contrato_pieza_id', 'serie']);
            $table->index(['contrato_pieza_tipo_id', 'numero_kit']);
        });

        Schema::create('archivos_contrato_pieza', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contrato_pieza_id')->constrained('contratos_pieza')->cascadeOnDelete();
            $table->foreignId('pieza_contrato_id')->nullable()->constrained('piezas_contrato')->nullOnDelete();
            $table->string('alcance', 32);
            $table->string('nombre');
            $table->string('ruta');
            $table->string('estado_autorizacion', 32)->nullable();
            $table->foreignId('autorizado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('autorizado_en')->nullable();
            $table->text('motivo_rechazo')->nullable();
            $table->timestamps();

            $table->index(['contrato_pieza_id', 'alcance']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivos_contrato_pieza');
        Schema::dropIfExists('piezas_contrato');
        Schema::dropIfExists('contrato_pieza_tipos');
        Schema::dropIfExists('contratos_pieza');
    }
};
