<?php

namespace Database\Seeders;

use App\Enums\EstadoUsuario;
use App\Enums\UserRoleEnumerate;
use App\Models\ArchivoContratoPieza;
use App\Models\ContratoPieza;
use App\Models\ContratoPiezaTipo;
use App\Models\Proveedor;
use App\Models\Role;
use App\Models\TipoEmpresa;
use App\Models\User;
use App\Services\ControlCalidad\ContratoPiezaGeneracionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Empresas y contratos de prueba del dominio control de calidad.
 * Idempotente: se puede volver a ejecutar sin duplicar.
 */
class ControlCalidadContratosPruebaSeeder extends Seeder
{
    public const PASSWORD = '123456';

    public function run(): void
    {
        $gerenteId = Role::query()->where('nombre', UserRoleEnumerate::GERENTE->value)->value('id');
        $tipoEmpresaId = TipoEmpresa::query()->value('id');

        if (! $gerenteId || ! $tipoEmpresaId) {
            $this->command?->error('Faltan roles o tipos de empresa. Ejecuta RoleSeeder y TipoEmpresaSeeder.');

            return;
        }

        DB::connection('mysql5')->transaction(function () use ($gerenteId, $tipoEmpresaId): void {
            $sjs = $this->empresa('Industrias SJS Prueba', 'SJS260101AA1', 'sjs.prueba@control-calidad.test', $tipoEmpresaId);
            $intech = $this->empresa('Intech Prueba', 'INT260101AA1', 'intech.prueba@control-calidad.test', $tipoEmpresaId);
            $usuarioSjs = $this->usuario('sjs.prueba@control-calidad.test', 'Gerente SJS Prueba', $sjs, $gerenteId);
            $usuarioIntech = $this->usuario('intech.prueba@control-calidad.test', 'Gerente Intech Prueba', $intech, $gerenteId);

            $generacion = app(ContratoPiezaGeneracionService::class);

            $borrador = $this->contrato($sjs, $intech, $usuarioSjs, 'Nave Los Mochis', ContratoPieza::ESTADO_BORRADOR, '2026-12-31');
            $generacion->sincronizarTipos($borrador, [[
                'nombre' => 'Marco',
                'clave_base' => 'mnt-190-20430',
                'cantidad' => 16,
                'unidad_medida' => 'Pieza',
            ]]);

            $enviado = $this->contrato($sjs, $intech, $usuarioSjs, 'Paquete estructura', ContratoPieza::ESTADO_ENVIADO, '2027-01-15');
            $generacion->sincronizarTipos($enviado, [[
                'nombre' => 'Soporte',
                'clave_base' => 'mnt-190-20430',
                'cantidad' => 6,
                'unidad_medida' => 'Pieza',
            ]]);
            $this->plano($enviado, 'plano-estructura.pdf', ArchivoContratoPieza::AUTORIZACION_PENDIENTE, null);

            $autorizado = $this->contrato($sjs, $intech, $usuarioSjs, 'Entrega soldadura', ContratoPieza::ESTADO_AUTORIZADO, '2026-11-30');
            $generacion->sincronizarTipos($autorizado, [[
                'nombre' => 'Tapa',
                'clave_base' => 'mnt-210-10001',
                'cantidad' => 2,
                'unidad_medida' => 'Pieza',
            ]]);
            $autorizado->tipos()->update([
                'estado_autorizacion' => ContratoPiezaTipo::AUTORIZACION_AUTORIZADO,
                'autorizado_por_user_id' => $usuarioIntech->id,
                'autorizado_en' => now(),
                'motivo_rechazo' => null,
            ]);
            $this->plano($autorizado, 'plano-soldadura.pdf', ArchivoContratoPieza::AUTORIZACION_AUTORIZADO, $usuarioIntech->id);

            $cambios = $this->contrato($sjs, $intech, $usuarioSjs, 'Corte de placas', ContratoPieza::ESTADO_REQUIERE_CAMBIOS, null);
            $generacion->sincronizarTipos($cambios, [[
                'nombre' => 'Placa',
                'clave_base' => 'mnt-300-00010',
                'cantidad' => 4,
                'unidad_medida' => 'Pieza',
            ]]);
            $cambios->tipos()->update([
                'estado_autorizacion' => ContratoPiezaTipo::AUTORIZACION_RECHAZADO,
                'autorizado_por_user_id' => $usuarioIntech->id,
                'autorizado_en' => now(),
                'motivo_rechazo' => 'La cantidad no coincide con el plano.',
            ]);
            $this->plano($cambios, 'plano-corte.pdf', ArchivoContratoPieza::AUTORIZACION_RECHAZADO, $usuarioIntech->id, 'Falta la vista de corte.');

            $recibido = $this->contrato($intech, $sjs, $usuarioIntech, 'Soporte Intech', ContratoPieza::ESTADO_ENVIADO, '2027-02-01');
            $generacion->sincronizarTipos($recibido, [[
                'nombre' => 'Brazo',
                'clave_base' => 'int-010-00020',
                'cantidad' => 2,
                'unidad_medida' => 'Pieza',
            ]]);
            $this->plano($recibido, 'plano-brazo.pdf', ArchivoContratoPieza::AUTORIZACION_PENDIENTE, null);
        });

        $this->command?->info('Contratos de prueba listos.');
        $this->command?->info('SJS: sjs.prueba@control-calidad.test / '.self::PASSWORD);
        $this->command?->info('Intech: intech.prueba@control-calidad.test / '.self::PASSWORD);
    }

    private function empresa(string $nombre, string $rfc, string $email, int $tipoEmpresaId): Proveedor
    {
        return Proveedor::withoutGlobalScopes()->updateOrCreate(
            ['rfc' => $rfc],
            [
                'nombre_comercial' => $nombre,
                'razon_social' => $nombre.' S.A. de C.V.',
                'email' => $email,
                'telefono' => '6680000000',
                'estatus' => EstadoUsuario::REGISTRADO->value,
                'tipos_empresa_id' => $tipoEmpresaId,
                'descripcion_giro_empresa' => 'Cuenta de prueba de control de calidad',
                'direccion_empresa' => 'Los Mochis, Sinaloa',
                'estado' => 'Sinaloa',
                'municipio' => 'Ahome',
                'codigo_postal' => '81200',
                'nombre_propietario' => $nombre,
                'nombre_de_quien_registra' => 'Datos de prueba',
                'es_cuenta_de_pruebas' => true,
                'perfil_empresa_completo' => true,
            ]
        );
    }

    private function usuario(string $email, string $nombre, Proveedor $proveedor, int $gerenteId): User
    {
        $user = User::on('mysql5')->firstOrCreate(
            ['email' => $email],
            [
                'name' => $nombre,
                'password' => self::PASSWORD,
                'role_id' => $gerenteId,
                'email_verified_at' => now(),
                'es_cuenta_de_pruebas' => true,
                'ultima_empresa_id' => $proveedor->id,
            ]
        );

        $user->forceFill([
            'role_id' => $gerenteId,
            'ultima_empresa_id' => $proveedor->id,
            'es_cuenta_de_pruebas' => true,
        ])->save();

        $user->proveedores()->syncWithoutDetaching([
            $proveedor->id => [
                'tipo_relacion' => 'PRINCIPAL',
                'activo' => true,
                'fecha_asignacion' => now(),
                'role_id' => $gerenteId,
                'observaciones' => 'Usuario de prueba de control de calidad',
            ],
        ]);

        $user->grantClientApp('gestion');

        return $user;
    }

    private function contrato(
        Proveedor $genera,
        Proveedor $cliente,
        User $creador,
        string $proyecto,
        string $estado,
        ?string $plazo
    ): ContratoPieza {
        $contrato = ContratoPieza::query()->firstOrCreate(
            [
                'empresa_genera_id' => $genera->id,
                'proyecto' => $proyecto,
            ],
            [
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'empresa_cliente_id' => $cliente->id,
                'descripcion' => $proyecto,
                'plazo_estimado' => $plazo,
                'estado' => $estado,
                'creado_por_user_id' => $creador->id,
            ]
        );

        $contrato->update([
            'empresa_cliente_id' => $cliente->id,
            'descripcion' => $contrato->descripcion ?: $proyecto,
            'plazo_estimado' => $plazo,
            'estado' => $estado,
            'creado_por_user_id' => $creador->id,
            'uuid' => $contrato->uuid ?: (string) \Illuminate\Support\Str::uuid(),
        ]);

        return $contrato;
    }

    private function plano(
        ContratoPieza $contrato,
        string $nombre,
        string $estado,
        ?int $userId,
        ?string $motivo = null
    ): void {
        $ruta = 'control-calidad/prueba/'.$contrato->id.'-'.$nombre;
        \Illuminate\Support\Facades\Storage::disk('public')->put($ruta, 'Plano de prueba '.$nombre);

        ArchivoContratoPieza::query()->updateOrCreate(
            [
                'contrato_pieza_id' => $contrato->id,
                'nombre' => $nombre,
                'alcance' => ArchivoContratoPieza::ALCANCE_PLANO,
            ],
            [
                'ruta' => $ruta,
                'estado_autorizacion' => $estado,
                'autorizado_por_user_id' => $userId,
                'autorizado_en' => $userId ? now() : null,
                'motivo_rechazo' => $motivo,
            ]
        );
    }
}
