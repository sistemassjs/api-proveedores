<?php

namespace App\Support;

use App\Enums\UserRoleEnumerate;
use App\Models\User;
use App\Models\UserProveedor;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Destinatarios y entrega de los avisos del módulo de proyectos.
 * El rol sale de la membresía y, si falta, del rol de la cuenta.
 */
class ProyectoAviso
{
    /**
     * @return Collection<int, User>
     */
    public static function destinatarios(int $proveedorId, ?int $exceptoUserId = null): Collection
    {
        $permitidos = [
            UserRoleEnumerate::GERENTE->value,
            UserRoleEnumerate::SUPERVISOR->value,
        ];

        $userIds = UserProveedor::query()
            ->where('proveedor_id', $proveedorId)
            ->where('activo', true)
            ->pluck('user_id');

        return User::query()
            ->with('role')
            ->whereIn('id', $userIds)
            ->get()
            ->filter(function (User $usuario) use ($proveedorId, $permitidos, $exceptoUserId) {
                if ($exceptoUserId && (int) $usuario->id === (int) $exceptoUserId) {
                    return false;
                }

                return in_array(
                    $usuario->nombreRolEnProveedor($proveedorId),
                    $permitidos,
                    true
                );
            })
            ->values();
    }

    /**
     * Envía cada canal por separado para que el push salga aunque falle el aviso en tiempo real.
     *
     * @param  callable(): Notification  $crear
     * @param  array<string, mixed>  $contexto
     */
    public static function enviar(
        int $proveedorId,
        ?int $exceptoUserId,
        callable $crear,
        array $contexto,
        string $sinDestinatarios,
        string $fallo
    ): void {
        $usuarios = self::destinatarios($proveedorId, $exceptoUserId);

        if ($usuarios->isEmpty()) {
            Log::warning($sinDestinatarios, $contexto + [
                'proveedor_id' => $proveedorId,
            ]);

            return;
        }

        foreach ($usuarios as $usuario) {
            $aviso = $crear();

            foreach ($aviso->via($usuario) as $canal) {
                try {
                    $usuario->notifyNow(clone $aviso, [$canal]);
                } catch (\Throwable $exception) {
                    Log::warning($fallo, $contexto + [
                        'user_id' => $usuario->id,
                        'proveedor_id' => $proveedorId,
                        'canal' => $canal,
                        'error' => $exception->getMessage(),
                    ]);
                }
            }
        }
    }
}
