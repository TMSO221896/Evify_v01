<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Evento;
use Illuminate\Support\Facades\Auth;

class EventoController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json([], 200);
        $eventos = Evento::where('fk_id_user', $user->id)->orderBy('fecha_evento', 'desc')->get();

        // Attach lightweight aggregates for the dashboard cards
        $eventosEnriched = $eventos->map(function($ev){
            $id = $ev->id_evento;
            $totalSolicitudes = \DB::table('solicitud_servicio')->where('fk_id_evento', $id)->count();
            $confirmadas = \DB::table('solicitud_servicio')->where('fk_id_evento', $id)->where('estado', 'aceptada')->count();
            // Presupuesto: sum of subtotals for solicitudes in reservacion/aceptada/cotizacion (best-effort)
            $presupuesto = (float) \DB::table('solicitud_servicio')->where('fk_id_evento', $id)->whereIn('estado', ['cotizando','reservacion','aceptada'])->sum('subtotal');
            return array_merge($ev->toArray(), [
                'stats' => [
                    'solicitudes' => $totalSolicitudes,
                    'confirmadas' => $confirmadas,
                    'presupuesto' => $presupuesto,
                ]
            ]);
        });

        return response()->json(['eventos' => $eventosEnriched]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        // Allow latitude/longitude to be nullable (frontend may not always provide them)
        $data = $request->validate([
            'nombre_evento' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            // require event date to be today or in the future to prevent past events
            'fecha_evento' => 'required|date|after_or_equal:today',
            'hora_evento' => 'required',
            'direccion' => 'nullable|string|max:255',
            'latitud_evento' => 'nullable|numeric',
            'longitud_evento' => 'nullable|numeric',
        ]);

        // Quick logging to help trace duplicate-creation issues reported by users
        \Log::info('EventoController@store attempt', [
            'user_id' => $user->id,
            'payload' => $data,
            'ip' => $request->ip(),
        ]);

        // Defensive duplicate-detection: if the same user created an event with
        // identical key fields in the last few seconds, return the existing record
        // instead of creating duplicates (helps when the client fires multiple
        // requests due to double-clicks or duplicate listeners).
        $recentWindowSeconds = 5;
        $duplicate = Evento::where('fk_id_user', $user->id)
            ->where('nombre_evento', $data['nombre_evento'])
            ->where('fecha_evento', $data['fecha_evento'])
            ->where('hora_evento', $data['hora_evento'])
            ->where(function($q) use ($data) {
                if (!empty($data['direccion'])) {
                    $q->where('direccion', $data['direccion']);
                } else {
                    $q->whereNull('direccion');
                }
            })
            ->where('created_at', '>=', now()->subSeconds($recentWindowSeconds))
            ->first();

        if ($duplicate) {
            \Log::warning('Duplicate evento detected, returning existing', ['existing_id' => $duplicate->id_evento, 'user_id' => $user->id]);
            return response()->json(['evento' => $duplicate, 'duplicate' => true], 200);
        }

        // Generate a 6-character alphanumeric ID for the evento primary key
        $idEvento = $this->generateAlnumId(6);

        $evento = Evento::create([
            'id_evento' => $idEvento,
            'fk_id_user' => $user->id,
            'nombre_evento' => $data['nombre_evento'],
            'descripcion' => $data['descripcion'] ?? null,
            'fecha_evento' => $data['fecha_evento'],
            'hora_evento' => $data['hora_evento'],
            'direccion' => $data['direccion'] ?? null,
            'latitud_evento' => $data['latitud_evento'] ?? null,
            'longitud_evento' => $data['longitud_evento'] ?? null,
            // Do not set 'estado' here; let the DB default apply (migration defines the allowed values)
        ]);

        \Log::info('Evento created', ['id_evento' => $evento->id_evento, 'user_id' => $user->id]);

        return response()->json(['evento' => $evento], 201);
    }

    /**
     * Destroy an evento if it has no active solicitudes. Returns 409 when blocked.
     */
    public function destroy(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['message' => 'Unauthenticated'], 401);

        // Ensure the event belongs to the user
        $evento = Evento::where('id_evento', $id)->where('fk_id_user', $user->id)->first();
        if (!$evento) return response()->json(['message' => 'Evento no encontrado'], 404);

        // Check for active solicitudes linked to this evento. Considered active if estado not in ['rechazada','cancelado']
        $hasSolicitudes = \DB::table('solicitud_servicio')
            ->where('fk_id_evento', $id)
            ->whereNotIn('estado', ['rechazada', 'cancelado'])
            ->exists();

        if ($hasSolicitudes) {
            return response()->json(['message' => 'Este evento tiene solicitudes en curso y no puede eliminarse.', 'blocked' => true], 409);
        }

        // Safe to delete
        try {
            $evento->delete();
            return response()->json(['message' => 'Evento eliminado'], 200);
        } catch (\Exception $e) {
            \Log::error('Failed to delete evento '.$id.': '.$e->getMessage());
            return response()->json(['message' => 'No se pudo eliminar el evento'], 500);
        }
    }

    /**
     * Upload a cover image for the given evento.
     * Only the evento owner may upload. Stores file in 'public/eventos' and
     * sets Evento.ruta_imagen to the stored path.
     */
    public function uploadCover(Request $request, $id)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $evento = Evento::where('id_evento', $id)->where('fk_id_user', $user->id)->first();
        if (!$evento) return response()->json(['error' => 'Evento no encontrado o no autorizado'], 404);

        $data = $request->validate([
            'cover' => 'required|file|image|max:5120', // max 5MB
        ]);

        try {
            $file = $request->file('cover');
            // store in storage/app/public/eventos
            $path = $file->store('eventos', 'public');
            $evento->ruta_imagen = $path;
            $evento->save();

            $url = asset('storage/' . ltrim($path, '/'));

            return response()->json(['success' => true, 'ruta_imagen' => $path, 'url' => $url]);
        } catch (\Exception $e) {
            \Log::error('Failed to upload evento cover: ' . $e->getMessage());
            return response()->json(['error' => 'No se pudo guardar la imagen'], 500);
        }
    }

    /**
     * Generate a secure alphanumeric ID (A-Z0-9) and ensure uniqueness in the evento table.
     */
    private function generateAlnumId(int $length = 6)
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $maxAttempts = 8;
        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $id = '';
            for ($i = 0; $i < $length; $i++) {
                $id .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            // ensure no collision
            if (!Evento::where('id_evento', $id)->exists()) {
                return $id;
            }
        }
        // If collisions keep happening (very unlikely), fall back to a uniqid-based value trimmed to length
        return strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', uniqid('', true)), 0, $length));
    }
}
