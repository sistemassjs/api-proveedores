<?php

namespace App\Notifications\Proyecto;

use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Traits\NotificationCorrelationId;
use App\Traits\TargetsClientApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProyectoInvitacionRespuestaNotification extends Notification implements ShouldBroadcastNow
{
    use NotificationCorrelationId;
    use Queueable;
    use TargetsClientApp;

    public function __construct(
        protected Proyecto $proyecto,
        protected Proveedor $empresaResponde,
        protected bool $acepto,
        protected int $empresaDestinoId
    ) {
        $this->forClientApps('gestion');
    }

    public function via(object $notifiable): array
    {
        $via = ['database', 'broadcast'];

        if ($this->notifiableHasFcmTokens($notifiable)) {
            $via[] = 'fcm';
        }

        return $via;
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->payload());
    }

    public function broadcastType(): string
    {
        return 'proyecto-invitacion-respuesta';
    }

    public function toFcm(object $notifiable): void
    {
        if (! $this->notifiableHasFcmTokens($notifiable)) {
            return;
        }

        $titulo = $this->titulo();
        $cuerpo = $this->cuerpo();

        $this->sendFcmToNotifiable($notifiable, [
            'title' => $titulo,
            'body' => $cuerpo,
        ], $this->withClientAppMeta($this->withNotificationCorrelationId([
            'titulo' => $titulo,
            'mensaje' => $cuerpo,
            'tipo' => 'proyecto-invitacion-respuesta',
            'type' => 'proyecto-invitacion-respuesta',
            'entityId' => (string) $this->proyecto->id,
            'proyecto_id' => (string) $this->proyecto->id,
            'proveedor_id' => (string) $this->empresaDestinoId,
            'proveedorId' => (string) $this->empresaDestinoId,
            'action' => 'view',
            'title' => $titulo,
            'body' => $cuerpo,
            'url' => $this->urlDetalle(),
            'action_url' => $this->urlDetalle(),
            'timestamp' => now()->toIso8601String(),
        ])));
    }

    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return $this->withClientAppMeta($this->withNotificationCorrelationId([
            'type' => 'proyecto-invitacion-respuesta',
            'tipo' => 'Proyectos',
            'titulo' => $this->titulo(),
            'mensaje' => $this->cuerpo(),
            'icono' => '',
            'entityId' => $this->proyecto->id,
            'proyecto_id' => $this->proyecto->id,
            'proveedor_id' => $this->empresaDestinoId,
            'proveedorId' => $this->empresaDestinoId,
            'data' => [
                'id' => $this->proyecto->id,
                'proyecto_id' => $this->proyecto->id,
                'nombre' => $this->proyecto->nombre,
                'empresa_responde_id' => $this->empresaResponde->id,
                'acepto' => $this->acepto,
                'proveedor_id' => $this->empresaDestinoId,
            ],
            'url' => $this->urlDetalle(),
            'action_url' => $this->urlDetalle(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function titulo(): string
    {
        return $this->acepto ? 'Invitación aceptada' : 'Invitación rechazada';
    }

    private function cuerpo(): string
    {
        $accion = $this->acepto ? 'aceptó' : 'rechazó';

        return $this->empresaResponde->nombre_comercial.' '.$accion.' la invitación a «'.$this->proyecto->nombre.'».';
    }

    private function urlDetalle(): string
    {
        return '/pages/proveedor/proyectos/'.$this->proyecto->id;
    }
}
