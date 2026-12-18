<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    public function up(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        $schema->create('proyectos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_crea_id')->constrained('proveedores')->restrictOnDelete();
            $table->string('nombre', 160);
            $table->text('descripcion')->nullable();
            $table->string('estado', 32)->default('activo');
            $table->date('plazo_estimado')->nullable();
            $table->foreignId('creado_por_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('estado');
            $table->index('empresa_crea_id');
            $table->index(['empresa_crea_id', 'nombre']);
        });

        $schema->create('proyecto_empresas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyecto_id')->constrained('proyectos')->cascadeOnDelete();
            $table->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->string('estado', 32)->default('pendiente');
            $table->dateTime('invitado_en')->nullable();
            $table->dateTime('respondido_en')->nullable();
            $table->timestamps();

            $table->unique(['proyecto_id', 'proveedor_id']);
            $table->index('estado');
            $table->index('proveedor_id');
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(self::CONNECTION);
        $schema->dropIfExists('proyecto_empresas');
        $schema->dropIfExists('proyectos');
    }
};
