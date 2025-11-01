<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Mensaje;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class MensajeController extends Controller
{
    /**
     * Show the messages UI (chat) — main entry.
     */
    public function index()
    {
        return view('messages.index');
    }

    /**
     * Return JSON conversation between authenticated user and $otherId
     */
    public function conversation($otherId)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);
        $role = request()->query('rol');
        if (!$role) return response()->json(['error' => 'Missing role parameter (rol)'], 400);
        $allowed = ['proveedor','anfitrion'];
        if (!in_array($role, $allowed)) return response()->json(['error' => 'Invalid role'], 400);
        // Build a conservative query that:
        // - Only returns messages for the requested role
        // - Includes messages sent by the other party to the current user
        // - Includes messages sent by the current user only from the sender-side copy (which we mark as leido=true)
        // This prevents recipient-side mirrored copies (created for the opposite role) from appearing as outgoing messages
        // when the same physical user has both roles.
        $messages = Mensaje::where('rol', $role)
            ->where(function($q) use ($user, $otherId){
                $q->where(function($q1) use ($user, $otherId){
                    // messages where the other user is the sender and current user is the recipient
                    $q1->where('fk_id_emisor', $otherId)->where('fk_id_receptor', $user->id);
                })->orWhere(function($q2) use ($user, $otherId){
                    // messages where current user is the sender but only include the sender-side copy (leido = true)
                    $q2->where('fk_id_emisor', $user->id)->where('fk_id_receptor', $otherId)->where('leido', true);
                });
            })
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json($messages);
    }

    /**
     * Return recent contacts (users) the authenticated user has messages with.
     */
    public function contacts()
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);
        $role = request()->query('rol');
        if (!$role) return response()->json(['error' => 'Missing role parameter (rol)'], 400);
        $allowed = ['proveedor','anfitrion'];
        if (!in_array($role, $allowed)) return response()->json(['error' => 'Invalid role'], 400);

        $sent = Mensaje::where('rol', $role)->where('fk_id_emisor', $user->id)->select('fk_id_receptor as user_id')->distinct()->pluck('user_id')->toArray();
        $received = Mensaje::where('rol', $role)->where('fk_id_receptor', $user->id)->select('fk_id_emisor as user_id')->distinct()->pluck('user_id')->toArray();
        $ids = array_values(array_unique(array_merge($sent, $received)));
        $users = [];
        if (count($ids)){
            $users = \App\Models\User::whereIn('id', $ids)->select('id','name','email')->get();
            // Replace name with provider company name when contact is a provider
            foreach ($users as $u) {
                try {
                    $perfil = \App\Models\PerfilesProveedor::where('user_id', $u->id)->first();
                    if ($perfil && !empty($perfil->empresa)) {
                        // expose empresa as the name so the frontend shows company name
                        $u->name = $perfil->empresa;
                        // also include a flag for clarity
                        $u->is_proveedor = true;
                    } else {
                        $u->is_proveedor = false;
                    }
                } catch (\Exception $e) {
                    // ignore lookup errors and leave the original name
                    $u->is_proveedor = false;
                }
            }
        }

        // Fallback: for providers, include recent requesters who created solicitudes for this provider's servicios
        if ($role === 'proveedor') {
            try {
                $perfil = \App\Models\PerfilesProveedor::where('user_id', $user->id)->first();
                $perfilId = $perfil ? $perfil->id : null;
                $q = \Illuminate\Support\Facades\DB::table('solicitud_servicio')
                        ->join('servicios', 'solicitud_servicio.fk_id_servicio', '=', 'servicios.id_servicio')
                    ->join('evento', 'solicitud_servicio.fk_id_evento', '=', 'evento.id_evento')
                    ->whereNotIn('solicitud_servicio.estado', ['rechazada','cancelado']);
                if ($perfilId) {
                    $q->where('servicios.fk_id_perfil_proveedor', $perfilId);
                } else {
                    $q->where('servicios.fk_id_user', $user->id);
                }
                $solicitantes = $q->select('evento.fk_id_user as user_id')->distinct()->pluck('user_id')->toArray();

                $missing = array_diff($solicitantes, $ids);
                if (count($missing)) {
                    $more = \App\Models\User::whereIn('id', $missing)->select('id','name','email')->get();
                    // Merge unique by id
                    $existingIds = collect($users)->pluck('id')->toArray();
                    foreach ($more as $m) {
                        if (!in_array($m->id, $existingIds)) {
                            try {
                                $perfil = \App\Models\PerfilesProveedor::where('user_id', $m->id)->first();
                                if ($perfil && !empty($perfil->empresa)) {
                                    $m->name = $perfil->empresa;
                                    $m->is_proveedor = true;
                                } else {
                                    $m->is_proveedor = false;
                                }
                            } catch (\Exception $e) {
                                $m->is_proveedor = false;
                            }
                            $users->push($m);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::warning('contacts(): fallback solicitation lookup failed: '.$e->getMessage());
            }
        }
        return response()->json($users);
    }

    /**
     * Given a solicitud id, return the partner user id for the authenticated user.
     * For provider: returns the requester (evento.fk_id_user)
     * For anfitrion: returns the provider (servicio.fk_id_user)
     */
    public function partnerForSolicitud($solicitudId)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $role = request()->query('rol'); if (!$role) return response()->json(['error'=>'Missing role parameter (rol)'],400);

        try {
            $row = \Illuminate\Support\Facades\DB::table('solicitud_servicio')
                ->where('id_solicitud', $solicitudId)
                ->join('evento','solicitud_servicio.fk_id_evento','=','evento.id_evento')
                ->join('servicios','solicitud_servicio.fk_id_servicio','=','servicios.id_servicio')
                    ->select('solicitud_servicio.*','evento.fk_id_user as requester_id','servicios.fk_id_user as provider_user_id','servicios.fk_id_perfil_proveedor as provider_perfil_id')
                ->first();

            if (!$row) return response()->json(['error'=>'Not found'],404);

            if ($role === 'proveedor') {
                // authenticated must be provider for this servicio
                $providerUserId = null;
                if (!empty($row->provider_perfil_id)) {
                    $providerUserId = \Illuminate\Support\Facades\DB::table('perfiles_proveedor')->where('id', $row->provider_perfil_id)->value('user_id');
                }
                if (!$providerUserId) $providerUserId = $row->provider_user_id ?? null;
                if ($user->id != $providerUserId) return response()->json(['error'=>'Forbidden'],403);
                return response()->json(['partner_id' => $row->requester_id]);
            }
            if ($role === 'anfitrion') {
                if ($user->id != $row->requester_id) return response()->json(['error'=>'Forbidden'],403);
                // return provider canonical user id
                $providerUserId = null;
                if (!empty($row->provider_perfil_id)) {
                    $providerUserId = \Illuminate\Support\Facades\DB::table('perfiles_proveedor')->where('id', $row->provider_perfil_id)->value('user_id');
                }
                if (!$providerUserId) $providerUserId = $row->provider_user_id ?? null;
                return response()->json(['partner_id' => $providerUserId]);
            }
            return response()->json(['error'=>'Invalid role'],400);
        } catch (\Exception $e) {
            Log::warning('partnerForSolicitud failed: '.$e->getMessage());
            return response()->json(['error'=>'Server error'],500);
        }
    }

    /**
     * Store a new message from authenticated user.
     * Payload: { fk_id_receptor, contenido, fk_id_solicitud (optional) }
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        // Accept either a text message (contenido) or an image upload (imagen).
        $validated = $request->validate([
            'fk_id_receptor' => 'required|integer|exists:users,id',
            'contenido' => 'nullable|string|max:2000',
            'imagen' => 'nullable|file|image|max:5120',
            'fk_id_solicitud' => 'nullable|string|max:6',
            'rol' => 'required|string|in:proveedor,anfitrion',
        ]);

        $data = $validated;

        // If an image file was uploaded, store it and set contenido to a JSON payload
        if ($request->hasFile('imagen') && $request->file('imagen')->isValid()) {
            $path = $request->file('imagen')->store('mensajes', 'public');
            // create a structured content for images
            $data['contenido'] = json_encode([ 'type' => 'image', 'url' => Storage::url($path), 'filename' => basename($path) ]);
        }

        if (empty($data['contenido'])) {
            return response()->json(['error' => 'contenido o imagen requerido'], 422);
        }

        try{
            $role = $data['rol'];
            $otherRole = $role === 'proveedor' ? 'anfitrion' : 'proveedor';

            // wrap in transaction to avoid partial writes
            $msgSender = null;
            $msgRecipient = null;
            DB::transaction(function() use (&$msgSender, &$msgRecipient, $user, $data, $role, $otherRole) {
                // sender-side copy (visible in sender's dashboard) - mark as read for sender
                $msgSender = Mensaje::create([
                    'fk_id_solicitud' => $data['fk_id_solicitud'] ?? null,
                    'fk_id_emisor' => $user->id,
                    'fk_id_receptor' => $data['fk_id_receptor'],
                    'contenido' => $data['contenido'],
                    'leido' => true,
                    'rol' => $role,
                ]);

                // recipient-side copy (visible in recipient's dashboard) - mark as unread
                $msgRecipient = Mensaje::create([
                    'fk_id_solicitud' => $data['fk_id_solicitud'] ?? null,
                    'fk_id_emisor' => $user->id,
                    'fk_id_receptor' => $data['fk_id_receptor'],
                    'contenido' => $data['contenido'],
                    'leido' => false,
                    'rol' => $otherRole,
                ]);
            });

            // Log created message ids for easier debugging of visibility
            Log::info('Mensaje created', [ 'sender_id' => $msgSender->id_mensaje ?? null, 'recipient_id' => $msgRecipient->id_mensaje ?? null, 'fk_id_emisor' => $user->id, 'fk_id_receptor' => $data['fk_id_receptor'], 'role_sender' => $role, 'role_recipient' => $otherRole ]);

            // Create or increment an aggregated notification for the recipient
            try {
                \App\Http\Controllers\NotificationController::createOrIncrementForMessage($msgRecipient, $otherRole);
            } catch (\Exception $e) {
                Log::warning('Failed to create notification for mensaje: '.$e->getMessage());
            }

            return response()->json(['success' => true, 'mensaje' => $msgSender]);
        }catch(\Exception $e){
            Log::error('Mensaje store failed: '.$e->getMessage());
            return response()->json(['error' => 'No se pudo enviar el mensaje'], 500);
        }
    }

    /**
     * Typing indicator: set current user typing status toward a partner (short TTL)
     * POST payload: { partner_id }
     */
    public function setTyping(Request $request)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $data = $request->validate([ 'partner_id' => 'required|integer|exists:users,id', 'rol' => 'required|string|in:proveedor,anfitrion' ]);
        $key = 'typing:'.$user->id.':'.$data['partner_id'].':'.$data['rol'];
        // store a short-lived flag
        Cache::put($key, true, now()->addSeconds(6));
        return response()->json(['success'=>true]);
    }

    /**
     * Check if a partner is typing to the authenticated user.
     * Query: ?partner=ID&rol=...
     */
    public function isTyping(Request $request)
    {
        $user = Auth::user(); if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        $partner = $request->query('partner');
        $rol = $request->query('rol');
        if (!$partner || !$rol) return response()->json(['error'=>'partner and rol required'],400);
        $key = 'typing:'.$partner.':'.$user->id.':'.$rol; // partner -> user
        $typing = Cache::has($key);
        return response()->json(['typing' => $typing]);
    }

    /**
     * Mark a message as read (only receiver can mark read)
     */
    public function markRead($id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $msg = Mensaje::find($id);
        if (!$msg) return response()->json(['error' => 'Not found'], 404);
        if ($msg->fk_id_receptor != $user->id) return response()->json(['error' => 'Forbidden'], 403);

        $msg->leido = true;
        $msg->save();
        return response()->json(['success' => true]);
    }
}
