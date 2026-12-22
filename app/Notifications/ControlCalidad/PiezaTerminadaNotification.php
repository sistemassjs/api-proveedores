<?php

namespace App\Notifications\ControlCalidad;

use App\Channels\FcmChannel;
use App\Models\PiezaTerminada;
use App\Traits\NotificationCorrelationId;
use App\Traits\TargetsClientApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class PiezaTerminadaNotification extends Notification implements ShouldBroadcastNow
{
    use NotificationCorrelationId;
    use Queueable;
    use TargetsClientApp;

    public function __construct(
        protected PiezaTerminada $pieza,
        protected int $proveedorDestinoId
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
        return 'pieza-terminada';
    }

    public function toFcm(object $notifiable): array
    {
        $titulo = 'Pieza terminada';
        $cuerpo = 'Se registró una pieza terminada del contrato '.$this->folioContrato().'.';

        return [
            'notification' => [
                'title' => $titulo,
                'body' => $cuerpo,
                'icon' => '/assets/icon/favicon.png',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ],
            'data' => $this->withClientAppMeta($this->withNotificationCorrelationId([
                'type' => 'pieza-terminada',
                'entityId' => (string) $this->pieza->id,
                'proyecto_id' => (string) $this->pieza->proyecto_id,
                'contrato_id' => (string) $this->pieza->contrato_pieza_id,
                'proveedorId' => (string) $this->proveedorDestinoId,
                'action' => 'view',
                'title' => $titulo,
                'body' => $cuerpo,
                'url' => $this->urlReporte(),
                'action_url' => $this->urlReporte(),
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
            'type' => 'pieza-terminada',
            'tipo' => 'Producción',
            'titulo' => 'Pieza terminada',
            'mensaje' => 'Se registró una pieza terminada del contrato '.$this->folioContrato().' en el proyecto '.$this->nombreProyecto().'.',
            'icono' => '',
            'data' => [
                'id' => $this->pieza->id,
                'proyecto_id' => $this->pieza->proyecto_id,
                'contrato_id' => $this->pieza->contrato_pieza_id,
                'proyecto' => $this->nombreProyecto(),
            ],
            'url' => $this->urlReporte(),
            'action_url' => $this->urlReporte(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function folioContrato(): string
    {
        $contrato = $this->pieza->contrato;
        if (! $contrato) {
            return '';
        }

        $folio = $contrato->folioEtiqueta();
        $nombre = trim((string) $contrato->nombre);

        return $nombre !== '' ? $folio.' '.$nombre : $folio;
    }

    private function nombreProyecto(): string
    {
        if ($this->pieza->relationLoaded('proyecto') || $this->pieza->proyecto) {
            return (string) ($this->pieza->proyecto?->nombre ?? '');
        }

        return '';
    }

    private function urlReporte(): string
    {
        return '/pages/proveedor/proyectos/'.$this->pieza->proyecto_id
            .'?produccion=1&piezaId='.$this->pieza->id;
    }
}
