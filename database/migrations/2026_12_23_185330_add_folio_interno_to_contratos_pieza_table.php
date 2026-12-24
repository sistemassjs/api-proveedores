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
            $table->string('folio_interno_genera', 40)->nullable()->after('folio');
            $table->string('folio_interno_cliente', 40)->nullable()->after('folio_interno_genera');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropColumn(['folio_interno_genera', 'folio_interno_cliente']);
        });
    }
};
