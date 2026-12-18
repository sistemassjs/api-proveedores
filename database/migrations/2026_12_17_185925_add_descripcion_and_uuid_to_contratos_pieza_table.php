<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->after('id');
            $table->text('descripcion')->nullable()->after('empresa_cliente_id');
        });

        $rows = DB::table('contratos_pieza')->whereNull('uuid')->pluck('id');
        foreach ($rows as $id) {
            DB::table('contratos_pieza')->where('id', $id)->update([
                'uuid' => (string) Str::uuid(),
            ]);
        }

        // NOT NULL + unique sin doctrine/dbal change()
        DB::statement('ALTER TABLE contratos_pieza MODIFY uuid CHAR(36) NOT NULL');
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->unique('uuid');
        });
    }

    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'descripcion']);
        });
    }
};
