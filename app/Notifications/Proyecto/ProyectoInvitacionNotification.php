<?php

namespace App\Notifications\Proyecto;

use App\Channels\FcmChannel;
use App\Models\Proyecto;
use App\Models\Proveedor;
use App\Traits\NotificationCorrelationId;
use App\Traits\TargetsClientApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ProyectoInvitacionNotification extends Notification implements ShouldBroadcastNow
{
    use NotificationCorrelationId;
    use Queueable;
    use TargetsClientApp;

    public function __construct(
        protected Proyecto $proyecto,
        protected Proveedor $empresaInvita,
        protected int $empresaInvitadaId = 0
    ) {
        $this->forClientApps('gestion');
    }

    public function via(object $notifiable): array
    {
        $channels = ['broadcast', 'database'];

        if ($this->notifiableHasFcmTokens($notifiable)) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->payload());
    }

    public function broadcastType(): string
    {
        return 'proyecto-invitacion';
    }

    public function toFcm(object $notifiable): array
    {
        $titulo = 'Invitación a proyecto';
        $cuerpo = $this->empresaInvita->nombre_comercial.' te invita a «'.$this->proyecto->nombre.'».';

        return [
            'notification' => [
                'title' => $titulo,
                'body' => $cuerpo,
                'icon' => '/assets/icon/favicon.png',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ],
            'data' => $this->withClientAppMeta($this->withNotificationCorrelationId([
                'type' => 'proyecto-invitacion',
                'entityId' => (string) $this->proyecto->id,
                'proveedorId' => (string) $this->empresaInvitadaId,
                'action' => 'view',
                'title' => $titulo,
                'body' => $cuerpo,
                'url' => $this->urlDetalle(),
                'timestamp' => now()->toISOString(),
            ])),
        ];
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
            'tipo' => 'Proyectos',
            'titulo' => 'Invitación a proyecto',
            'mensaje' => $this->empresaInvita->nombre_comercial.' te invita a «'.$this->proyecto->nombre.'».',
            'icono' => '',
            'data' => [
                'id' => $this->proyecto->id,
                'nombre' => $this->proyecto->nombre,
                'empresa_invita_id' => $this->empresaInvita->id,
            ],
            'url' => $this->urlDetalle(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function urlDetalle(): string
    {
        return '/pages/proveedor/proyectos/'.$this->proyecto->id;
    }
}
