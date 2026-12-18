<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->string('nombre', 160)->nullable()->after('uuid');
            $table->unsignedInteger('folio')->nullable()->after('nombre');
        });

        $proyectos = DB::table('contratos_pieza')
            ->select('proyecto_id')
            ->distinct()
            ->pluck('proyecto_id');

        foreach ($proyectos as $proyectoId) {
            $contratos = DB::table('contratos_pieza')
                ->where('proyecto_id', $proyectoId)
                ->orderBy('id')
                ->get(['id', 'descripcion']);

            $folio = 1;
            foreach ($contratos as $contrato) {
                $nombre = trim((string) ($contrato->descripcion ?? ''));
                if ($nombre === '') {
                    $nombre = 'Contrato '.$folio;
                } elseif (mb_strlen($nombre) > 160) {
                    $nombre = mb_substr($nombre, 0, 160);
                }

                DB::table('contratos_pieza')->where('id', $contrato->id)->update([
                    'folio' => $folio,
                    'nombre' => $nombre,
                ]);
                $folio++;
            }
        }

        DB::statement('ALTER TABLE contratos_pieza MODIFY nombre VARCHAR(160) NOT NULL');
        DB::statement('ALTER TABLE contratos_pieza MODIFY folio INT UNSIGNED NOT NULL');

        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->unique(['proyecto_id', 'folio'], 'contratos_pieza_proyecto_folio_unique');
        });
    }

    public function down(): void
    {
        Schema::table('contratos_pieza', function (Blueprint $table) {
            $table->dropUnique('contratos_pieza_proyecto_folio_unique');
            $table->dropColumn(['nombre', 'folio']);
        });
    }
};
