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
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->json('terminos')->nullable()->after('plazo_estimado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropColumn('terminos');
        });
    }
};
