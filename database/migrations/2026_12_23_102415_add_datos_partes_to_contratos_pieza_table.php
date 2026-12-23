<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->json('datos_partes')->nullable()->after('terminos');
        });
    }

    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropColumn('datos_partes');
        });
    }
};
