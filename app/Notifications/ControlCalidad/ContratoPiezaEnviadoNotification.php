<?php

namespace App\Notifications\ControlCalidad;

use App\Channels\FcmChannel;
use App\Models\ContratoPieza;
use App\Traits\NotificationCorrelationId;
use App\Traits\TargetsClientApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class ContratoPiezaEnviadoNotification extends Notification implements ShouldBroadcastNow
{
    use NotificationCorrelationId;
    use Queueable;
    use TargetsClientApp;

    public function __construct(
        protected ContratoPieza $contrato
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
        return 'contrato-pieza-enviado';
    }

    public function toFcm(object $notifiable): array
    {
        $titulo = 'Contrato '.$this->nombreProyecto();
        $cuerpo = 'La empresa que genera el contrato lo envió para autorización.';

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
                'proveedor_id' => (string) $this->contrato->empresa_cliente_id,
                'proveedorId' => (string) $this->contrato->empresa_cliente_id,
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
        $destinoId = (int) $this->contrato->empresa_cliente_id;

        return $this->withClientAppMeta($this->withNotificationCorrelationId([
            'type' => 'contrato-pieza',
            'tipo' => 'Control de calidad',
            'titulo' => 'Contrato por autorizar',
            'mensaje' => 'El proyecto '.$this->nombreProyecto().' está listo para autorizar planos y conceptos.',
            'icono' => '',
            'entityId' => $this->contrato->id,
            'proyecto_id' => $this->contrato->proyecto_id,
            'proveedor_id' => $destinoId,
            'proveedorId' => $destinoId,
            'data' => [
                'id' => $this->contrato->id,
                'contrato_id' => $this->contrato->id,
                'proyecto_id' => $this->contrato->proyecto_id,
                'proyecto' => $this->nombreProyecto(),
                'empresa_genera_id' => $this->contrato->empresa_genera_id,
                'empresa_cliente_id' => $this->contrato->empresa_cliente_id,
                'proveedor_id' => $destinoId,
            ],
            'url' => $this->urlDetalle(),
            'action_url' => $this->urlDetalle(),
            'timestamp' => now()->toISOString(),
        ]));
    }

    private function nombreProyecto(): string
    {
        if ($this->contrato->relationLoaded('proyecto') || $this->contrato->proyecto) {
            return (string) ($this->contrato->proyecto?->nombre ?? '');
        }

        return '';
    }

    /** Path relativo canónico bajo el proyecto (misma convención que invitaciones). */
    private function urlDetalle(): string
    {
        $proyectoId = (int) $this->contrato->proyecto_id;

        return '/pages/proveedor/proyectos/'.$proyectoId.'?contratoId='.$this->contrato->id;
    }
}
