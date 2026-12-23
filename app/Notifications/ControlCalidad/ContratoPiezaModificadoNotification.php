<?php

namespace App\Notifications\ControlCalidad;

use App\Channels\FcmChannel;
use App\Models\ContratoPieza;
use App\Models\Proveedor;
use App\Traits\NotificationCorrelationId;
use App\Traits\TargetsClientApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ContratoPiezaModificadoNotification extends Notification implements ShouldBroadcastNow
{
    use NotificationCorrelationId;
    use Queueable;
    use TargetsClientApp;

    public function __construct(
        protected ContratoPieza $contrato,
        protected Proveedor $empresaModifica,
        protected int $empresaDestinoId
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
        return 'contrato-pieza';
    }

    public function toFcm(object $notifiable): array
    {
        $titulo = 'Contrato modificado';
        $cuerpo = $this->cuerpo();

        return [
            'notification' => [
                'title' => $titulo,
                'body' => $cuerpo,
                'icon' => '/assets/icon/favicon.png',
                'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            ],
            'data' => $this->withClientAppMeta($this->withNotificationCorrelationId([
                'type' => 'contrato-pieza',
                'entityId' => (string) $this->contrato->id,
                'proyecto_id' => (string) $this->contrato->proyecto_id,
                'proveedor_id' => (string) $this->empresaDestinoId,
                'proveedorId' => (string) $this->empresaDestinoId,
                'action' => 'view',
                'title' => $titulo,
                'body' => $cuerpo,
                'url' => $this->urlDetalle(),
                'action_url' => $this->urlDetalle(),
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
            'type' => 'contrato-pieza',
            'tipo' => 'Control de calidad',
            'titulo' => 'Contrato modificado',
            'mensaje' => $this->cuerpo(),
            'icono' => '',
            'entityId' => $this->contrato->id,
            'proyecto_id' => $this->contrato->proyecto_id,
            'proveedor_id' => $this->empresaDestinoId,
            'proveedorId' => $this->empresaDestinoId,
            'data' => [
                'id' => $this->contrato->id,
                'contrato_id' => $this->contrato->id,
                'proyecto_id' => $this->contrato->proyecto_id,
                'proyecto' => $this->nombreProyecto(),
                'empresa_modifica_id' => $this->empresaModifica->id,
                'empresa_genera_id' => $this->contrato->empresa_genera_id,
                'empresa_cliente_id' => $this->contrato->empresa_cliente_id,
                'proveedor_id' => $this->empresaDestinoId,
            ],
            'url' => $this->urlDetalle(),
            'action_url' => $this->urlDetalle(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function cuerpo(): string
    {
        return $this->empresaModifica->nombre_comercial
            .' modificó el contrato '.$this->folioContrato()
            .' del proyecto '.$this->nombreProyecto().'.';
    }

    private function folioContrato(): string
    {
        $folio = $this->contrato->folioEtiqueta();
        $nombre = trim((string) $this->contrato->nombre);

        return $nombre !== '' ? $folio.' '.$nombre : $folio;
    }

    private function nombreProyecto(): string
    {
        $nombre = trim((string) ($this->contrato->proyecto?->nombre ?? ''));

        return $nombre !== '' ? $nombre : 'sin nombre';
    }

    private function urlDetalle(): string
    {
        return '/pages/proveedor/proyectos/'.$this->contrato->proyecto_id
            .'?contratoId='.$this->contrato->id;
    }
}
