<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PushNotification;
use App\Services\Auth\EmpresaActivaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Enviar una notificación a un usuario específico
     */
    public function sendToUser(Request $request, $userId)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'nullable|string|in:info,success,warning,error,danger',
            'data' => 'nullable|array',
        ]);

        $user = User::findOrFail($userId);

        try {
            $user->notify(new PushNotification(
                $request->input('title'),
                $request->input('message'),
                $request->input('type', 'info'),
                $request->input('data', [])
            ));

            return response()->json([
                'success' => true,
                'message' => 'Notificación enviada exitosamente',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar la notificación',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enviar una notificación al usuario autenticado
     */
    public function sendToCurrentUser(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'nullable|string|in:info,success,warning,error,danger',
            'data' => 'nullable|array',
        ]);

        $user = Auth::user();

        try {
            $user->notify(new PushNotification(
                $request->input('title'),
                $request->input('message'),
                $request->input('type', 'info'),
                $request->input('data', [])
            ));

            return response()->json([
                'success' => true,
                'message' => 'Notificación enviada exitosamente',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar la notificación',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Enviar notificación de prueba
     */
    public function sendTest(Request $request)
    {
        $user = Auth::user();

        try {
            $user->notify(new PushNotification(
                '🔔 Notificación de Prueba',
                'Esta es una notificación de prueba desde la API. ¡El sistema de WebSocket está funcionando correctamente!',
                'success',
                [
                    'timestamp' => now()->toIsoString(),
                    'source' => 'api_test',
                    'test' => true,
                ]
            ));

            return response()->json([
                'success' => true,
                'message' => 'Notificación de prueba enviada',
                'info' => 'Revisa la aplicación, deberías ver la notificación en tiempo real',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al enviar la notificación de prueba',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener las notificaciones del usuario autenticado.
     *
     * Query `read`:
     * - omitido / `0` / `unread` → solo no leídas (default)
     * - `1` / `read` → solo leídas
     * - `all` → todas
     */
    public function getNotifications(Request $request)
    {
        $user = Auth::user();
        $readParam = strtolower(trim((string) $request->input('read', 'unread')));

        $query = $user->notifications()->latest();
        $this->soloNotificacionesConJsonValido($query);
        $this->aplicarFiltroEmpresa($query, $request);

        if (in_array($readParam, ['1', 'true', 'read', 'leidas', 'leídas'], true)) {
            $query->whereNotNull('read_at');
        } elseif (in_array($readParam, ['all', 'todas', '*'], true)) {
            // sin filtro de lectura
        } else {
            // Default: no leídas
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Eliminar una notificación del usuario autenticado.
     */
    public function destroy(string $notificationId)
    {
        $user = Auth::user();
        $notification = $user->notifications()->find($notificationId);

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notificación eliminada',
        ]);
    }

    /**
     * Marcar una notificación como leída
     */
    public function markAsRead($notificationId)
    {
        $user = Auth::user();

        $notification = $user->notifications()->find($notificationId);

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notificación marcada como leída',
        ]);
    }

    /**
     * Marcar todas las notificaciones como leídas
     */
    public function markAllAsRead(Request $request)
    {
        $user = Auth::user();
        $query = $user->unreadNotifications();
        $this->soloNotificacionesConJsonValido($query);
        $this->aplicarFiltroEmpresa($query, $request);
        $query->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Todas las notificaciones marcadas como leídas',
        ]);
    }

    /**
     * Polling endpoint para notificaciones
     * Usado por el servicio SSE/Polling del frontend
     */
    public function poll(Request $request)
    {
        $user = Auth::user();
        $lastTimestamp = $request->query('last_timestamp');

        $query = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');

        $this->soloNotificacionesConJsonValido($query);
        $this->aplicarFiltroEmpresa($query, $request);

        if ($lastTimestamp) {
            $query->where('created_at', '>', $lastTimestamp);
        }

        $notifications = $query->take(50)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'has_changes' => $notifications->count() > 0,
                'notifications' => $notifications,
                'timestamp' => now()->toIsoString(),
                'unread_count' => $this->contarNoLeidasDeEmpresa($user, $request)
            ]
        ]);
    }

    /**
     * Contar notificaciones de SP por estatus (rechazada, aprobada, pagada, pendiente)
     * Solo cuenta las notificaciones NO LEÍDAS
     */
    public function countsSPByStatus(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        if (! $request->filled('proveedor_id')) {
            $activa = app(EmpresaActivaService::class)->resolver($user);
            if ($activa) {
                $request->merge(['proveedor_id' => $activa->id]);
            }
        }

        // Obtener todas las notificaciones no leídas del tipo 'solicitud_pago'
        $notificaciones = $user->unreadNotifications()
            ->whereRaw($this->jsonTexto('$.tipo').' = ?', ['solicitud_pago']);
        $this->soloNotificacionesConJsonValido($notificaciones);
        $this->aplicarFiltroEmpresa($notificaciones, $request);
        $notificaciones = $notificaciones->get();

        // Contar por subtipo (estatus)
        $counts = [
            'rechazada' => 0,
            'pagada' => 0,
            'pendiente' => 0,
            'en_proceso' => 0,
        ];

        foreach ($notificaciones as $notificacion) {
            $data = is_string($notificacion->data) ? json_decode($notificacion->data, true) : $notificacion->data;
            $subtipo = is_array($data) ? ($data['subtipo'] ?? null) : null;
            
            if (isset($counts[$subtipo])) {
                $counts[$subtipo]++;
            }
        }

        return response()->json([
            'success' => true,
            'data' => $counts,
        ]);
    }

    /**
     * Marcar notificación como leída por tipo y SP específica
     */
    public function markAsReadByTipoAndSP(Request $request)
    {
        $request->validate([
            'solicitud_pago_id' => 'required|integer',
            'subtipo' => 'required|string|in:rechazada,pagada,pendiente,en_proceso',
        ]);

        $user = Auth::user();
        $solicitudPagoId = $request->input('solicitud_pago_id');
        $subtipo = $request->input('subtipo');

        // Buscar la notificación no leída que corresponda a la SP y tipo específico
        $notificaciones = $user->unreadNotifications()
            ->whereRaw($this->jsonTexto('$.tipo').' = ?', ['solicitud_pago'])
            ->whereRaw($this->jsonTexto('$.subtipo').' = ?', [$subtipo]);
        $this->soloNotificacionesConJsonValido($notificaciones);
        $notificaciones = $notificaciones->get();

        // Filtrar por solicitud_pago_id
        $notificacionId = null;
        foreach ($notificaciones as $notif) {
            $data = is_string($notif->data) ? json_decode($notif->data, true) : $notif->data;
            if (isset($data['solicitud_pago_id']) && $data['solicitud_pago_id'] == $solicitudPagoId) {
                $notificacionId = $notif->id;
                break;
            }
        }

        if (!$notificacionId) {
            return response()->json([
                'success' => false,
                'message' => 'Notificación no encontrada',
            ], 404);
        }

        // Marcar como leída directamente usando el ID
        $user->unreadNotifications()->where('id', $notificacionId)->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Notificación marcada como leída',
        ]);
    }

    /**
     * Con la app abierta la bandeja pide proveedor_id: esa empresa, más avisos sin empresa (cuenta).
     */
    private function aplicarFiltroEmpresa($query, Request $request): void
    {
        $raw = $request->input('proveedor_id');
        if ($raw === null || $raw === '') {
            return;
        }

        $id = (string) ((int) $raw);
        $proveedorId = $this->jsonTexto('$.proveedor_id');
        $proveedorCamel = $this->jsonTexto('$.proveedorId');
        $emisor = $this->jsonTexto('$.proveedor_emisor_id');
        $anidado = $this->jsonTexto('$.data.proveedor_id');

        $query->where(function ($q) use ($id, $proveedorId, $proveedorCamel, $emisor, $anidado) {
            $q->where(function ($match) use ($id, $proveedorId, $proveedorCamel, $emisor, $anidado) {
                $match->whereRaw("{$proveedorId} = ?", [$id])
                    ->orWhereRaw("{$proveedorCamel} = ?", [$id])
                    ->orWhereRaw("{$emisor} = ?", [$id])
                    ->orWhereRaw("{$anidado} = ?", [$id]);
            })->orWhere(function ($sinEmpresa) use ($proveedorId, $proveedorCamel, $emisor, $anidado) {
                $sinEmpresa->whereRaw("{$proveedorId} IS NULL")
                    ->whereRaw("{$proveedorCamel} IS NULL")
                    ->whereRaw("{$emisor} IS NULL")
                    ->whereRaw("{$anidado} IS NULL");
            });
        });
    }

    /**
     * Lee un campo del JSON guardado en notifications.data (columna texto).
     * Si el texto no es JSON válido, devuelve null y la bandeja no se cae.
     */
    private function jsonTexto(string $path): string
    {
        return "CASE WHEN JSON_VALID(`data`) THEN NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(`data`, '{$path}')), 'null'), '') ELSE NULL END";
    }

    private function contarNoLeidasDeEmpresa($user, Request $request): int
    {
        $query = $user->unreadNotifications();
        $this->soloNotificacionesConJsonValido($query);
        $this->aplicarFiltroEmpresa($query, $request);

        return $query->count();
    }

    /**
     * notifications.data es texto. Un registro que no sea JSON tumba el listado al leerlo.
     *
     * @param  \Illuminate\Database\Eloquent\Relations\MorphMany|\Illuminate\Database\Eloquent\Builder  $query
     */
    private function soloNotificacionesConJsonValido($query): void
    {
        $query->whereRaw('JSON_VALID(`data`)');
    }
}
