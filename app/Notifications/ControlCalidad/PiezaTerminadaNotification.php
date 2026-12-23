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
        $channels = [];

        if ($this->notifiableHasFcmTokens($notifiable)) {
            $channels[] = FcmChannel::class;
        }

        $channels[] = 'database';
        $channels[] = 'broadcast';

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
        $cuerpo = $this->cuerpo();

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
                'proveedor_id' => (string) $this->proveedorDestinoId,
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
            'mensaje' => $this->cuerpo(),
            'icono' => '',
            'entityId' => $this->pieza->id,
            'proyecto_id' => $this->pieza->proyecto_id,
            'proveedor_id' => $this->proveedorDestinoId,
            'proveedorId' => $this->proveedorDestinoId,
            'data' => [
                'id' => $this->pieza->id,
                'proyecto_id' => $this->pieza->proyecto_id,
                'contrato_id' => $this->pieza->contrato_pieza_id,
                'proyecto' => $this->nombreProyecto(),
                'proveedor_id' => $this->proveedorDestinoId,
            ],
            'url' => $this->urlReporte(),
            'action_url' => $this->urlReporte(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function cuerpo(): string
    {
        $fabricante = $this->nombreFabricante();
        $contrato = $this->folioContrato();
        $proyecto = $this->nombreProyecto();

        return $fabricante.' registró una pieza terminada del contrato '.$contrato
            .' en el proyecto '.$proyecto.'.';
    }

    private function nombreFabricante(): string
    {
        $nombre = trim((string) ($this->pieza->empresaRegistro?->nombre_comercial ?? ''));
        if ($nombre !== '') {
            return $nombre;
        }

        $nombre = trim((string) ($this->pieza->contrato?->empresaGenera?->nombre_comercial ?? ''));

        return $nombre !== '' ? $nombre : 'El fabricante';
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
