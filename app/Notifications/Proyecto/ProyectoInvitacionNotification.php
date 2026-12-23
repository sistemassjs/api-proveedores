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
        return 'proyecto-invitacion';
    }

    public function toFcm(object $notifiable): void
    {
        if (! $this->notifiableHasFcmTokens($notifiable)) {
            return;
        }

        $titulo = 'Invitación a proyecto';
        $cuerpo = $this->cuerpo();

        $this->sendFcmToNotifiable($notifiable, [
            'title' => $titulo,
            'body' => $cuerpo,
        ], $this->withClientAppMeta($this->withNotificationCorrelationId([
            'titulo' => $titulo,
            'mensaje' => $cuerpo,
            'tipo' => 'proyecto-invitacion',
            'type' => 'proyecto-invitacion',
            'entityId' => (string) $this->proyecto->id,
            'proyecto_id' => (string) $this->proyecto->id,
            'proveedor_id' => (string) $this->empresaInvitadaId,
            'proveedorId' => (string) $this->empresaInvitadaId,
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
            'type' => 'proyecto-invitacion',
            'tipo' => 'Proyectos',
            'titulo' => 'Invitación a proyecto',
            'mensaje' => $this->cuerpo(),
            'icono' => '',
            'entityId' => $this->proyecto->id,
            'proyecto_id' => $this->proyecto->id,
            'proveedor_id' => $this->empresaInvitadaId,
            'proveedorId' => $this->empresaInvitadaId,
            'data' => [
                'id' => $this->proyecto->id,
                'proyecto_id' => $this->proyecto->id,
                'nombre' => $this->proyecto->nombre,
                'empresa_invita_id' => $this->empresaInvita->id,
                'proveedor_id' => $this->empresaInvitadaId,
            ],
            'url' => $this->urlDetalle(),
            'action_url' => $this->urlDetalle(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function cuerpo(): string
    {
        return $this->empresaInvita->nombre_comercial.' te invita a «'.$this->proyecto->nombre.'».';
    }

    private function urlDetalle(): string
    {
        return '/pages/proveedor/proyectos/'.$this->proyecto->id;
    }
}
