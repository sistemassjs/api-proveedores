<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    public function up(): void
    {
        Schema::connection(self::CONNECTION)->table('documentos_validados', function (Blueprint $table) {
            $table->string('archivo_nombre', 255)->nullable()->after('estatus');
            $table->string('archivo_ruta', 500)->nullable()->after('archivo_nombre');
            $table->string('archivo_mime', 80)->nullable()->after('archivo_ruta');
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->after('archivo_mime')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::connection(self::CONNECTION)->table('documentos_validados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['archivo_nombre', 'archivo_ruta', 'archivo_mime']);
        });
    }
};
