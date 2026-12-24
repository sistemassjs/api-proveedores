<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const CONNECTION = 'mysql5';

    private const TOKEN_SJS_1155 = 'c8e2a91f4b7d6035e1c9a4b8d2f6073c5e1a9b4d';

    public function up(): void
    {
        Schema::connection(self::CONNECTION)->table('documentos_validados', function (Blueprint $table) {
            $table->json('empresa_datos')->nullable()->after('empresa_nombre');
        });

        $ruta = 'documentos-validados/seed/sjs-1155.pdf';
        $existePdf = Storage::disk('public')->exists($ruta);

        DB::connection(self::CONNECTION)
            ->table('documentos_validados')
            ->where('token', self::TOKEN_SJS_1155)
            ->update([
                'empresa_datos' => json_encode([
                    'nombre' => 'SJS Construcciones, S.A. de C.V.',
                    'rfc' => 'SCO170808628',
                    'email' => 'juliocsv@sjs.com.mx',
                    'telefono' => '+52 442 244 7580 · +52 668 162 5696',
                    'direccion' => 'C. Agave 9, int. 48, Zikura Zibatá, El Marqués, Querétaro · C. Venustiano Carranza 348 Ote., Col. Centro, C.P. 81200, Los Mochis, Sinaloa',
                    'pagina_web' => 'www.sjs.com.mx/granjas',
                    'logo_ruta' => null,
                ], JSON_UNESCAPED_UNICODE),
                'archivo_nombre' => $existePdf ? 'SJS_1155_Propuesta_Hacienda_Buena_Vista.pdf' : null,
                'archivo_ruta' => $existePdf ? $ruta : null,
                'archivo_mime' => $existePdf ? 'application/pdf' : null,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        Schema::connection(self::CONNECTION)->table('documentos_validados', function (Blueprint $table) {
            $table->dropColumn('empresa_datos');
        });
    }
};
