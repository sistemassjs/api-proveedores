<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    /** Token público estable del primer documento de la página de validación. */
    public const TOKEN_SJS_1155 = 'c8e2a91f4b7d6035e1c9a4b8d2f6073c5e1a9b4d';

    /**
     * Documentos con sello de validación digital (página pública).
     */
    public function up(): void
    {
        Schema::connection(self::CONNECTION)->create('documentos_validados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')
                ->nullable()
                ->constrained('proveedores')
                ->nullOnDelete();
            $table->string('token', 64);
            $table->string('titulo', 180);
            $table->string('folio', 40)->nullable();
            $table->string('tipo', 60)->nullable();
            $table->string('empresa_nombre', 180);
            $table->string('destinatario', 180)->nullable();
            $table->date('fecha_documento')->nullable();
            $table->string('lugar', 180)->nullable();
            $table->string('estatus', 20)->default('valido');
            $table->timestamps();

            $table->unique('token');
            $table->index('proveedor_id');
            $table->index('estatus');
        });

        $now = now();

        DB::connection(self::CONNECTION)->table('documentos_validados')->insert([
            'proveedor_id' => null,
            'token' => self::TOKEN_SJS_1155,
            'titulo' => 'Propuesta técnica y económica',
            'folio' => '1155',
            'tipo' => 'Propuesta',
            'empresa_nombre' => 'SJS Construcciones, S.A. de C.V.',
            'destinatario' => 'Hacienda Buena Vista',
            'fecha_documento' => '2026-12-22',
            'lugar' => 'Los Mochis, Sinaloa, México',
            'estatus' => 'valido',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::connection(self::CONNECTION)->dropIfExists('documentos_validados');
    }
};
