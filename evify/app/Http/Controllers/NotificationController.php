<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Mensaje;
use App\Models\Notificacion;
use Illuminate\Support\Facades\Log;

class NotificationController extends Controller
{
    /** Retorna la cantidad de notificaciones no leídas para el usuario autenticado. */
    public function unreadCount(Request $request)
    {
        $user = Auth::user();
        if (! $user) return response()->json(['unread' => 0]);

        // Usar la tabla mensajes como fuente de notificaciones: contar mensajes donde receptor es usuario y leido es false
        // Preferir contar desde la tabla notificaciones cuando esté presente (agregada)
        try {
            $count = Notificacion::where('fk_id_user', $user->id)->where('leido', false)->count();
            return response()->json(['unread' => (int) $count]);
        } catch (\Exception $e) {
            Log::warning('unreadCount fallback to mensajes: '.$e->getMessage());
            $count = Mensaje::where('fk_id_receptor', $user->id)->where('leido', false)->count();
            return response()->json(['unread' => (int) $count]);
        }
    }

    /**
     * Lista las notificaciones del usuario autenticado 
     */
    public function index(Request $request)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $items = Notificacion::where('fk_id_user', $user->id)->orderBy('created_at', 'desc')->limit(40)->get();
        return response()->json(['notificaciones' => $items]);
    }

    /**
     * Marca una notificación como leída
     */
    public function markRead(Request $request, $id)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $n = Notificacion::where('id_notificacion', $id)->where('fk_id_user', $user->id)->first();
        if (!$n) return response()->json(['error'=>'Not found'],404);
        $n->leido = true; $n->save();
        return response()->json(['success' => true]);
    }

    /**
     * Elimina una notificación
     */
    public function destroy(Request $request, $id)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $n = Notificacion::where('id_notificacion', $id)->where('fk_id_user', $user->id)->first();
        if (!$n) return response()->json(['error'=>'Not found'],404);
        $n->delete();
        return response()->json(['success' => true]);
    }

    /**
     *  Elimina todas las notificaciones para el usuario
     */
    public function clearAll(Request $request)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        Notificacion::where('fk_id_user', $user->id)->delete();
        return response()->json(['success' => true]);
    }

    /**
     * Crea o incrementa una notificación de nuevo mensaje para el receptor.
     * Llamado por MensajeController después de insertar el mensaje del receptor.
     */
    public static function createOrIncrementForMessage(Mensaje $mensaje, $recipientRole = null)
    {
        try {
            $recipientId = $mensaje->fk_id_receptor;
            $senderId = $mensaje->fk_id_emisor;
            $rol = $mensaje->rol; // The role context for the sender-side copy

            // Encontrar una notificación no leída existente de tipo nuevo_mensaje de este emisor
            $existing = Notificacion::where('fk_id_user', $recipientId)
                ->where('tipo', 'nuevo_mensaje')
                ->where('fk_origen', $senderId)
                ->where('leido', false)
                ->first();

            $senderName = optional($mensaje->emisor)->name ?? 'Proveedor';
            if ($existing) {
                $existing->contador = max(1, ($existing->contador ?? 1) + 1);
                $existing->mensaje = "Tienes {$existing->contador} mensajes de {$senderName}";
                $existing->datos = array_merge((array)$existing->datos, ['last_message_preview' => substr($mensaje->contenido,0,200)]);
                $existing->save();
                return $existing;
            }

            // Crear nueva notificación
            $n = Notificacion::create([
                'fk_id_user' => $recipientId,
                'fk_origen' => $senderId,
                'rol_origen' => $rol,
                'tipo' => 'nuevo_mensaje',
                'mensaje' => "Tienes 1 mensaje de {$senderName}",
                'url_destino' => '/mensajes?partner=' . $senderId . '&rol=' . ($recipientRole ?: $rol),
                'leido' => false,
                'contador' => 1,
                'datos' => ['preview' => substr($mensaje->contenido,0,200)],
            ]);
            return $n;
        } catch (\Exception $e) {
            Log::warning('createOrIncrementForMessage failed: '.$e->getMessage());
            return null;
        }
    }
}
