<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    public function up(): void
    {
        $schema = Schema::connection(self::CONNECTION);
        $db = DB::connection(self::CONNECTION);

        if (! $schema->hasColumn('contratos_pieza', 'proyecto_id')) {
            $schema->table('contratos_pieza', function (Blueprint $table) {
                $table->foreignId('proyecto_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('proyectos')
                    ->restrictOnDelete();
            });
        }

        $this->backfillProyectosDesdeContratos($db);

        $pendientes = $db->table('contratos_pieza')->whereNull('proyecto_id')->count();
        if ($pendientes > 0) {
            throw new RuntimeException(
                "add_proyecto_id_to_contratos_pieza: quedan {$pendientes} contratos sin proyecto_id tras backfill."
            );
        }

        // MySQL: dropear nullability (foreign ya existe).
        $db->statement('ALTER TABLE contratos_pieza MODIFY proyecto_id BIGINT UNSIGNED NOT NULL');

        if ($schema->hasColumn('contratos_pieza', 'proyecto')) {
            $schema->table('contratos_pieza', function (Blueprint $table) {
                $table->dropColumn('proyecto');
            });
        }

        Log::channel('migrations')->info('contratos_pieza: proyecto texto → proyecto_id', [
            'contratos' => $db->table('contratos_pieza')->count(),
            'proyectos' => $db->table('proyectos')->count(),
        ]);
    }

    public function down(): void
    {
        $schema = Schema::connection(self::CONNECTION);
        $db = DB::connection(self::CONNECTION);

        if (! $schema->hasColumn('contratos_pieza', 'proyecto')) {
            $schema->table('contratos_pieza', function (Blueprint $table) {
                $table->string('proyecto', 160)->nullable()->after('empresa_cliente_id');
            });
        }

        $contratos = $db->table('contratos_pieza as c')
            ->leftJoin('proyectos as p', 'p.id', '=', 'c.proyecto_id')
            ->select('c.id', 'p.nombre')
            ->get();

        foreach ($contratos as $row) {
            $db->table('contratos_pieza')->where('id', $row->id)->update([
                'proyecto' => $row->nombre ?: 'Proyecto',
            ]);
        }

        $db->statement('ALTER TABLE contratos_pieza MODIFY proyecto VARCHAR(160) NOT NULL');

        if ($schema->hasColumn('contratos_pieza', 'proyecto_id')) {
            $schema->table('contratos_pieza', function (Blueprint $table) {
                $table->dropForeign(['proyecto_id']);
                $table->dropColumn('proyecto_id');
            });
        }
    }

    private function backfillProyectosDesdeContratos($db): void
    {
        $now = now();
        $contratos = $db->table('contratos_pieza')->whereNull('proyecto_id')->orderBy('id')->get();

        foreach ($contratos as $contrato) {
            $nombre = trim((string) ($contrato->proyecto ?? ''));
            if ($nombre === '') {
                $nombre = 'Proyecto '.$contrato->id;
            }
            $nombre = mb_substr($nombre, 0, 160);

            $proyectoId = $db->table('proyectos')
                ->where('empresa_crea_id', $contrato->empresa_genera_id)
                ->where('nombre', $nombre)
                ->value('id');

            if (! $proyectoId) {
                $proyectoId = $db->table('proyectos')->insertGetId([
                    'empresa_crea_id' => $contrato->empresa_genera_id,
                    'nombre' => $nombre,
                    'descripcion' => null,
                    'estado' => 'activo',
                    'plazo_estimado' => $contrato->plazo_estimado,
                    'creado_por_user_id' => $contrato->creado_por_user_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->asegurarParticipante($db, $proyectoId, (int) $contrato->empresa_genera_id, 'aceptado', $now);
            }

            $this->asegurarParticipante($db, $proyectoId, (int) $contrato->empresa_genera_id, 'aceptado', $now);
            if ((int) $contrato->empresa_cliente_id !== (int) $contrato->empresa_genera_id) {
                $this->asegurarParticipante($db, $proyectoId, (int) $contrato->empresa_cliente_id, 'aceptado', $now);
            }

            $db->table('contratos_pieza')->where('id', $contrato->id)->update([
                'proyecto_id' => $proyectoId,
                'updated_at' => $now,
            ]);
        }
    }

    private function asegurarParticipante($db, int $proyectoId, int $proveedorId, string $estado, $now): void
    {
        $existe = $db->table('proyecto_empresas')
            ->where('proyecto_id', $proyectoId)
            ->where('proveedor_id', $proveedorId)
            ->exists();

        if ($existe) {
            return;
        }

        $db->table('proyecto_empresas')->insert([
            'proyecto_id' => $proyectoId,
            'proveedor_id' => $proveedorId,
            'estado' => $estado,
            'invitado_en' => $estado === 'aceptado' ? null : $now,
            'respondido_en' => $estado === 'aceptado' ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
