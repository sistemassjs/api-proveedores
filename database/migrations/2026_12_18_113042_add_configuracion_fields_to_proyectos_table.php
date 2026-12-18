<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    public function up(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        $schema->table('proyectos', function (Blueprint $table) {
            $table->unsignedInteger('folio')->nullable()->after('empresa_crea_id');
            $table->string('clave', 64)->nullable()->after('nombre');
            $table->date('fecha_inicio')->nullable()->after('plazo_estimado');
            $table->string('direccion_obra', 500)->nullable()->after('fecha_inicio');
            $table->text('notas_internas')->nullable()->after('descripcion');

            $table->unique(['empresa_crea_id', 'folio'], 'proyectos_empresa_folio_unique');
            $table->index(['empresa_crea_id', 'clave'], 'proyectos_empresa_clave_index');
        });

        // Backfill folio consecutivo por empresa creadora (orden de creación).
        $rows = DB::connection(self::CONNECTION)
            ->table('proyectos')
            ->orderBy('empresa_crea_id')
            ->orderBy('id')
            ->get(['id', 'empresa_crea_id']);

        $contadores = [];
        foreach ($rows as $row) {
            $empresaId = (int) $row->empresa_crea_id;
            $contadores[$empresaId] = ($contadores[$empresaId] ?? 0) + 1;
            DB::connection(self::CONNECTION)
                ->table('proyectos')
                ->where('id', $row->id)
                ->update(['folio' => $contadores[$empresaId]]);
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        $schema->table('proyectos', function (Blueprint $table) {
            $table->dropUnique('proyectos_empresa_folio_unique');
            $table->dropIndex('proyectos_empresa_clave_index');
            $table->dropColumn([
                'folio',
                'clave',
                'fecha_inicio',
                'direccion_obra',
                'notas_internas',
            ]);
        });
    }
};
