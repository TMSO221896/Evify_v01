<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Servicio;
use App\Models\Categoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use App\Mail\SolicitudCreadaProveedor;
use App\Mail\SolicitudCreadaAnfitrion;
use App\Models\Evento;
use App\Models\Mensaje;
use Illuminate\Support\Facades\Storage;

class EvifyController extends Controller
{
    /** Public landing page for Evify */
    public function landing()
    {
        // Read filters from query
        $q = request('servicio'); // service name
        $categoria = request('categoria'); // category id
        $fecha = request('fecha'); // event date (reserved for future availability filtering)
        $lugar = request('lugar'); // place text
        $lat = request('lat');
        $lng = request('lng');

        $categorias = Categoria::orderBy('nombre')->get(['id_categoria','nombre']);

        // Build sections: for each category, fetch up to 12 services (respecting name filter if provided)
        $sections = [];
        foreach ($categorias as $cat) {
            $qServicios = Servicio::with(['categoria','imagenes'])
                ->where('estado','activo')
                ->where('fk_id_categoria', $cat->id_categoria);
            if ($q) {
                $qServicios->where('nombre', 'like', "%{$q}%");
            }
            $items = $qServicios->latest()->take(12)->get();
            if ($items->count()) {
                $sections[] = [
                    'categoria' => $cat,
                    'servicios' => $items,
                ];
            }
        }

        // If user is authenticated, load their favorites to mark cards on the listing
        $favoriteIds = [];
        if (Auth::check()) {
            $favoriteIds = DB::table('favoritos')->where('fk_id_user', Auth::id())->pluck('fk_id_servicio')->map(function($v){ return (string)$v; })->toArray();
            // annotate servicios with es_favorito flag
            foreach ($sections as &$sec) {
                foreach ($sec['servicios'] as $svc) {
                    $svc->es_favorito = in_array((string)$svc->id_servicio, $favoriteIds);
                }
            }
        }

        return view('evify.index', [
            'sections' => $sections,
            'categorias' => $categorias,
            'filters' => [
                'servicio' => $q,
                'categoria' => $categoria,
                'fecha' => $fecha,
                'lugar' => $lugar,
                'lat' => $lat,
                'lng' => $lng,
            ],
        ]);
    }

    /** Store a new solicitud_servicio and notify provider & anfitrion via email */
    public function storeSolicitud(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthorized'], 401);

        // Log incoming payload for debugging (temporary)
        Log::debug('storeSolicitud payload', $request->all());

            $data = $request->validate([
                'fk_id_servicio' => 'required|string',
                'cantidad' => 'required|integer|min:1',
                // 'precio_unitario' column is NOT present in the solicitud_servicio table/migration;
                // do not require it here to avoid validation failures. Frontend may still send it.
                'subtotal' => 'required|numeric',
                'tipo_cotizacion' => 'required|in:reservacion,cotizacion',
                // evento: may include id_evento or full data
                'evento.id_evento' => 'nullable|string|exists:evento,id_evento',
                'evento.fecha_evento' => 'nullable|date',
                'evento.hora_evento' => 'nullable|string',
                'evento.latitud' => 'nullable|numeric',
                'evento.longitud' => 'nullable|numeric',
                'evento.direccion' => 'nullable|string',
                'evento.nombre_evento' => 'nullable|string',
            ]);

        // Determine servicio and canonical provider id early (defense-in-depth)
        $svcModel = Servicio::find($request->input('fk_id_servicio'));
        $providerUserId = null;
        if ($svcModel && !empty($svcModel->fk_id_perfil_proveedor)) {
            $providerUserId = DB::table('perfiles_proveedor')->where('id', $svcModel->fk_id_perfil_proveedor)->value('user_id');
        }
        if (!$providerUserId && $svcModel) {
            $providerUserId = $svcModel->fk_id_user ?? null;
        }

        // Prevent requesting a cotizacion on your own servicio
        if ($providerUserId && Auth::id() === $providerUserId) {
            return response()->json(['success' => false, 'error' => 'No puedes cotizar tu propio servicio.'], 403);
        }

        // Prevent cotizar while acting as 'proveedor' role (must switch to anfitrion)
        if (session('active_role') === 'proveedor') {
            return response()->json(['success' => false, 'error' => 'Estás en modo proveedor. Cambia a anfitrión para cotizar.'], 403);
        }

        // Ensure we have an evento id: create if necessary
        $eventoId = null;
        if (!empty($data['evento']['id_evento'])) {
            $eventoId = $data['evento']['id_evento'];
        } else {
            // require minimal evento fields
            if (empty($data['evento']['fecha_evento'])) {
                return response()->json(['error' => 'evento.fecha_evento required when evento.id_evento not provided'], 422);
            }
            try {
                    // Do not set 'estado' here; database default will apply.
                    // Generate a unique 6-char alphanumeric id_evento
                    $attempts = 0;
                    do {
                        $idEvento = $this->generateAlnumId(6);
                        $exists = DB::table('evento')->where('id_evento', $idEvento)->exists();
                        $attempts++;
                        if ($attempts >= 50) {
                            throw new \Exception('Unable to generate unique id_evento after multiple attempts');
                        }
                    } while ($exists);

                    $ev = Evento::create([
                        'id_evento' => $idEvento,
                        'fk_id_user' => $user->id,
                        'nombre_evento' => $data['evento']['nombre_evento'] ?? ('Evento de ' . $user->name),
                        'descripcion' => null,
                        'fecha_evento' => $data['evento']['fecha_evento'],
                        'hora_evento' => $data['evento']['hora_evento'] ?? null,
                        'latitud_evento' => $data['evento']['latitud'] ?? null,
                        'longitud_evento' => $data['evento']['longitud'] ?? null,
                        'direccion' => $data['evento']['direccion'] ?? null,
                        'ruta_imagen' => $data['evento']['ruta_imagen'] ?? null,
                    ]);
                    $eventoId = $ev->id_evento;
            } catch (\Exception $e) {
                Log::error('Failed to create evento for solicitud', ['payload' => $data['evento'], 'error' => $e->getMessage(), 'exception' => $e]);
                return response()->json(['success' => false, 'error' => 'No se pudo crear el evento: '.$e->getMessage()], 500);
            }
        }

        // Prevent duplicate solicitud for the same servicio and same evento
        $duplicate = DB::table('solicitud_servicio')
            ->where('fk_id_evento', $eventoId)
            ->where('fk_id_servicio', $data['fk_id_servicio'])
            ->whereNotIn('estado', ['rechazada', 'cancelado'])
            ->exists();
        if ($duplicate) {
            return response()->json(['success' => false, 'error' => 'Ya existe una solicitud activa para este servicio y evento.'], 422);
        }

        $now = Carbon::now();
        // Generate unique 6-char id for solicitud
        $attempts = 0;
        do {
            $idSolicitud = $this->generateAlnumId(6);
            $exists = DB::table('solicitud_servicio')->where('id_solicitud', $idSolicitud)->exists();
            $attempts++;
            if ($attempts >= 50) {
                return response()->json(['success' => false, 'error' => 'No se pudo generar un id único para la solicitud'], 500);
            }
        } while ($exists);

        $insert = [
            'id_solicitud' => $idSolicitud,
            'fk_id_evento' => $eventoId,
            'fk_id_servicio' => $data['fk_id_servicio'],
            'cantidad' => $data['cantidad'],
            'subtotal' => $data['subtotal'],
            'tipo_cotizacion' => $data['tipo_cotizacion'],
            'estado' => 'cotizando',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        try {
            DB::table('solicitud_servicio')->insert($insert);
            $id = $idSolicitud;
        } catch (\Exception $e) {
            // Log full exception and return JSON error so frontend can show details during debugging
            Log::error('Failed to insert solicitud_servicio', [
                'payload' => $insert,
                'error' => $e->getMessage(),
                'exception' => $e,
            ]);
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }

        // Load service and provider info to send emails
        $svc = Servicio::with('proveedor')->where('id_servicio', $data['fk_id_servicio'])->first();
        $provider = $svc?->proveedor ?? null;

        // Fetch event row for details
        $evento = Evento::find($eventoId);

        // Send email to provider
        try {
            if ($provider && $provider->email) {
                Mail::to($provider->email)->send(new SolicitudCreadaProveedor($id, $svc, $evento, $user));
            }
        } catch (\Exception $e) {
            // log and continue
            \Log::warning('Failed to send provider email for solicitud '.$id.': '.$e->getMessage());
        }

        // Send email to anfitrion (the requester) containing chat button
        try {
            if ($user->email) {
                Mail::to($user->email)->send(new SolicitudCreadaAnfitrion($id, $svc, $evento, $provider));
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to send anfitrion email for solicitud '.$id.': '.$e->getMessage());
        }

        // Create initial chat messages for both role contexts so both anfitrión and proveedor see the ticket
        try {
            if ($provider && $provider->id) {
                // Build a structured ticket payload so the frontend can render it nicely
                $ticket = [
                    'type' => 'ticket',
                    'solicitud_id' => $id,
                    'servicio' => [ 'id' => $svc?->id_servicio ?? null, 'nombre' => $svc?->nombre ?? null ],
                    'cantidad' => $data['cantidad'] ?? null,
                    'subtotal' => $data['subtotal'] ?? null,
                    'tipo' => $data['tipo_cotizacion'] ?? null,
                    'evento' => [
                        'id' => $evento?->id_evento ?? ($data['evento']['id_evento'] ?? null),
                        'nombre' => $evento?->nombre_evento ?? ($data['evento']['nombre_evento'] ?? null),
                        'fecha' => $evento?->fecha_evento ?? ($data['evento']['fecha_evento'] ?? null),
                        'hora' => $evento?->hora_evento ?? ($data['evento']['hora_evento'] ?? null),
                        'direccion' => $evento?->direccion ?? ($data['evento']['direccion'] ?? null),
                        'latitud' => $evento?->latitud_evento ?? ($data['evento']['latitud'] ?? null),
                        'longitud' => $evento?->longitud_evento ?? ($data['evento']['longitud'] ?? null),
                    ],
                    'created_at' => now()->toDateTimeString(),
                ];

                $payloadJson = json_encode($ticket, JSON_UNESCAPED_UNICODE);

                // Message visible in anfitrion role (sender view)
                try {
                    Mensaje::create([
                        'fk_id_solicitud' => $id,
                        'fk_id_emisor' => $user->id,
                        'fk_id_receptor' => $provider->id,
                        'contenido' => $payloadJson,
                        'leido' => true,
                        'rol' => 'anfitrion',
                    ]);
                } catch (\Exception $e2) {
                    \Log::warning('Failed to create anfitrion-scoped mensaje for solicitud '.$id.': '.$e2->getMessage());
                }

                // Message visible in proveedor role (receiver view)
                try {
                    Mensaje::create([
                        'fk_id_solicitud' => $id,
                        'fk_id_emisor' => $user->id,
                        'fk_id_receptor' => $provider->id,
                        'contenido' => $payloadJson,
                        'leido' => false,
                        'rol' => 'proveedor',
                    ]);
                } catch (\Exception $e3) {
                    \Log::warning('Failed to create proveedor-scoped mensaje for solicitud '.$id.': '.$e3->getMessage());
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Failed to create initial mensaje for solicitud '.$id.': '.$e->getMessage());
        }

        return response()->json(['success' => true, 'id' => $id]);
    }

    /** Provider accepts a solicitud */
    public function acceptSolicitud(Request $request, $id)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        try {
            $row = \Illuminate\Support\Facades\DB::table('solicitud_servicio')
                ->where('id_solicitud', $id)
                ->join('servicios','solicitud_servicio.fk_id_servicio','=','servicios.id_servicio')
                ->join('evento','solicitud_servicio.fk_id_evento','=','evento.id_evento')
                ->select('solicitud_servicio.*','servicios.fk_id_perfil_proveedor as provider_perfil_id','servicios.fk_id_user as provider_user_id')
                ->first();
            if (!$row) return response()->json(['error'=>'Not found'],404);
            // Determine canonical provider user id: prefer perfil->user_id if perfil exists
            $providerUserId = null;
            if (!empty($row->provider_perfil_id)) {
                $providerUserId = \Illuminate\Support\Facades\DB::table('perfiles_proveedor')->where('id', $row->provider_perfil_id)->value('user_id');
            }
            if (!$providerUserId) {
                $providerUserId = $row->provider_user_id ?? null;
            }
            if ($providerUserId != $user->id) return response()->json(['error'=>'Forbidden'],403);

            $updates = ['estado' => 'aceptada'];
            if ($row->tipo_cotizacion === 'cotizacion') {
                $updates['tipo_cotizacion'] = 'reservacion';
            }

            \Illuminate\Support\Facades\DB::table('solicitud_servicio')->where('id_solicitud', $id)->update($updates);

            // create notification messages for both roles
            $actorId = $user->id;
            $payload = json_encode(['type'=>'ticket_action','action'=>'accepted','solicitud_id'=>$id,'by'=>$actorId,'updated'=>$updates, 'timestamp' => now()->toDateTimeString()], JSON_UNESCAPED_UNICODE);
            // message for anfitrion
            \App\Models\Mensaje::create(['fk_id_solicitud'=>$id,'fk_id_emisor'=>$user->id,'fk_id_receptor'=> ($row->fk_id_evento ? \Illuminate\Support\Facades\DB::table('evento')->where('id_evento',$row->fk_id_evento)->value('fk_id_user') : null),'contenido'=>$payload,'leido'=>false,'rol'=>'anfitrion']);
            // message for proveedor (self-visible)
            \App\Models\Mensaje::create(['fk_id_solicitud'=>$id,'fk_id_emisor'=>$user->id,'fk_id_receptor'=> ($row->fk_id_evento ? \Illuminate\Support\Facades\DB::table('evento')->where('id_evento',$row->fk_id_evento)->value('fk_id_user') : null),'contenido'=>$payload,'leido'=>true,'rol'=>'proveedor']);

            return response()->json(['success'=>true,'updated'=>$updates]);
        } catch (\Exception $e){
            Log::error('acceptSolicitud failed: '.$e->getMessage());
            return response()->json(['error'=>'Server error'],500);
        }
    }

    /** Provider rejects a solicitud */
    public function rejectSolicitud(Request $request, $id)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        if (!$user) return response()->json(['error'=>'Unauthenticated'],401);
        try {
            $row = \Illuminate\Support\Facades\DB::table('solicitud_servicio')
                ->where('id_solicitud', $id)
                ->join('servicios','solicitud_servicio.fk_id_servicio','=','servicios.id_servicio')
                ->join('evento','solicitud_servicio.fk_id_evento','=','evento.id_evento')
                ->select('solicitud_servicio.*','servicios.fk_id_perfil_proveedor as provider_perfil_id','servicios.fk_id_user as provider_user_id')
                ->first();
            if (!$row) return response()->json(['error'=>'Not found'],404);
            $providerUserId = null;
            if (!empty($row->provider_perfil_id)) {
                $providerUserId = \Illuminate\Support\Facades\DB::table('perfiles_proveedor')->where('id', $row->provider_perfil_id)->value('user_id');
            }
            if (!$providerUserId) {
                $providerUserId = $row->provider_user_id ?? null;
            }
            if ($providerUserId != $user->id) return response()->json(['error'=>'Forbidden'],403);

            $updates = ['estado' => 'rechazada'];
            \Illuminate\Support\Facades\DB::table('solicitud_servicio')->where('id_solicitud', $id)->update($updates);

            $actorId = $user->id;
            $payload = json_encode(['type'=>'ticket_action','action'=>'rejected','solicitud_id'=>$id,'by'=>$actorId,'updated'=>$updates, 'timestamp' => now()->toDateTimeString()], JSON_UNESCAPED_UNICODE);
            \App\Models\Mensaje::create(['fk_id_solicitud'=>$id,'fk_id_emisor'=>$user->id,'fk_id_receptor'=> ($row->fk_id_evento ? \Illuminate\Support\Facades\DB::table('evento')->where('id_evento',$row->fk_id_evento)->value('fk_id_user') : null),'contenido'=>$payload,'leido'=>false,'rol'=>'anfitrion']);
            \App\Models\Mensaje::create(['fk_id_solicitud'=>$id,'fk_id_emisor'=>$user->id,'fk_id_receptor'=> ($row->fk_id_evento ? \Illuminate\Support\Facades\DB::table('evento')->where('id_evento',$row->fk_id_evento)->value('fk_id_user') : null),'contenido'=>$payload,'leido'=>true,'rol'=>'proveedor']);

            return response()->json(['success'=>true,'updated'=>$updates]);
        } catch (\Exception $e){
            Log::error('rejectSolicitud failed: '.$e->getMessage());
            return response()->json(['error'=>'Server error'],500);
        }
    }

    /** Category-focused page with map */
    public function categoria(Request $request, $id)
    {
        $q = $request->query('servicio');
        $fecha = $request->query('fecha');
        $lugar = $request->query('lugar');
        $lat = $request->query('lat');
        $lng = $request->query('lng');

        $categoria = Categoria::select('id_categoria','nombre')->findOrFail($id);

        $serviciosQ = Servicio::with(['categoria','imagenes','proveedor','zonasCobertura'])
            ->where('estado','activo')
            ->where('fk_id_categoria', $categoria->id_categoria);
        if ($q) $serviciosQ->where('nombre','like',"%{$q}%");

        $allServicios = $serviciosQ->latest()->get();

        // Si hay lat/lng, filtrar por radio de 50km usando zonas de cobertura
        $RADIUS_KM = 50;
        $filteredServicios = collect();
        if ($lat && $lng) {
            foreach ($allServicios as $svc) {
                foreach ($svc->zonasCobertura as $zona) {
                    if (!$zona->latitud || !$zona->longitud) continue;
                    $distance = $this->haversine($lat, $lng, $zona->latitud, $zona->longitud);
                    if ($distance <= $RADIUS_KM) {
                        $filteredServicios->push($svc);
                        break; // Solo agregar una vez si alguna zona está dentro del radio
                    }
                }
            }
        } else {
            $filteredServicios = $allServicios;
        }

        // Paginar manualmente los resultados filtrados
        $perPage = 24;
        $page = $request->query('page', 1);
        $servicios = new \Illuminate\Pagination\LengthAwarePaginator(
            $filteredServicios->forPage($page, $perPage),
            $filteredServicios->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Build map points aggregated by provider + zona (using zonas_cobertura_servicio)
        $points = [];
        foreach ($filteredServicios as $svc) {
            $providerId = $svc->fk_id_user ?? null;
            if (!$providerId) continue;
            foreach ($svc->zonasCobertura as $zona) {
                if (!$zona->latitud || !$zona->longitud) continue;
                $key = $providerId . '_' . round($zona->latitud, 6) . '_' . round($zona->longitud, 6);
                if (!isset($points[$key])) {
                    $points[$key] = [
                        'provider_id' => $providerId,
                        'lat' => (float)$zona->latitud,
                        'lng' => (float)$zona->longitud,
                        'services' => [],
                    ];
                }
                $alreadyAdded = false;
                foreach ($points[$key]['services'] as $s) {
                    if ($s['id'] === $svc->id_servicio) {
                        $alreadyAdded = true;
                        break;
                    }
                }
                if (!$alreadyAdded) {
                    $firstImg = optional($svc->imagenes->first());
                    $imgUrl = $firstImg ? $firstImg->url_imagen : null;
                    $imgSrc = $imgUrl ? (\Illuminate\Support\Str::startsWith($imgUrl, ['http://','https://']) ? $imgUrl : asset('storage/'.ltrim($imgUrl,'/'))) : null;
                    $points[$key]['services'][] = [
                        'id' => $svc->id_servicio,
                        'name' => $svc->nombre,
                        'image' => $imgSrc,
                    ];
                }
            }
        }

        $categorias = Categoria::orderBy('nombre')->get(['id_categoria','nombre']);

        // mark favorites for listing if user authenticated
        if (Auth::check()) {
            $favoriteIds = DB::table('favoritos')->where('fk_id_user', Auth::id())->pluck('fk_id_servicio')->map(function($v){ return (string)$v; })->toArray();
            foreach ($filteredServicios as $svc) {
                $svc->es_favorito = in_array((string)$svc->id_servicio, $favoriteIds);
            }
        }

        return view('evify.categoria', [
            'categoria' => $categoria,
            'servicios' => $servicios,
            'mapPoints' => array_values($points),
            'categorias' => $categorias,
            'filters' => [
                'servicio' => $q,
                'fecha' => $fecha,
                'lugar' => $lugar,
                'lat' => $lat,
                'lng' => $lng,
            ],
        ]);
    }

    // Haversine formula (km)
    private function haversine($lat1, $lng1, $lat2, $lng2)
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat/2) * sin($dLat/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLng/2) * sin($dLng/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $R * $c;
    }

    /**
     * Generate a cryptographically secure alphanumeric ID of given length.
     * Uses A-Z0-9 characters.
     */
    private function generateAlnumId($length = 6)
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $max = strlen($chars) - 1;
        $id = '';
        for ($i = 0; $i < $length; $i++) {
            $id .= $chars[random_int(0, $max)];
        }
        return $id;
    }
    /** Authenticated anfitrión dashboard */
    public function dashboard(Request $request)
    {
        $request->session()->put('active_role', 'anfitrion');
        return view('dashboards.anfitrion');
    }

    /**
     * Update authenticated user's profile (called via AJAX PATCH from anfitrion profile inline editor)
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        // Log incoming request for debugging while we diagnose why updates are not persisting
        try {
            \Log::debug('updateProfile called', [
                'user_id' => $user->id ?? null,
                'keys' => array_keys($request->all()),
                'has_file' => $request->hasFile('foto_perfil')
            ]);
        } catch (\Exception $e) { /* ignore logging failures */ }

        // If frontend sent direccion_latitud/direccion_longitud (older frontend), map them to
        // the canonical latitud/longitud DB fields so we don't require frontend changes.
        if ($request->filled('direccion_latitud')) {
            $request->merge(['latitud' => $request->input('direccion_latitud')]);
        }
        if ($request->filled('direccion_longitud')) {
            $request->merge(['longitud' => $request->input('direccion_longitud')]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150',
            'telefono' => 'nullable|string|max:20',
            'edad' => 'nullable|integer|min:0|max:120',
            'fecha_nacimiento' => 'nullable|date',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
            'sexo' => 'nullable|in:masculino,femenino,otro',
            'biografia' => 'nullable|string',
            'direccion' => 'nullable|string|max:255',
            'redes_sociales' => 'nullable|string',
            'foto_perfil' => 'nullable|file|image|max:5120',
        ]);

        try {
            // handle foto_perfil upload
            if ($request->hasFile('foto_perfil')) {
                $file = $request->file('foto_perfil');
                $path = $file->store('profiles', 'public');
                $validated['foto_perfil'] = $path;
            }

            // update allowed fields
            $user->fill(array_filter([
                'name' => $validated['name'] ?? null,
                'email' => $validated['email'] ?? null,
                'telefono' => $validated['telefono'] ?? null,
                'edad' => $validated['edad'] ?? null,
                'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
                'sexo' => $validated['sexo'] ?? null,
                'biografia' => $validated['biografia'] ?? null,
                'direccion' => $validated['direccion'] ?? null,
                'latitud' => $validated['latitud'] ?? null,
                'longitud' => $validated['longitud'] ?? null,
                'redes_sociales' => $validated['redes_sociales'] ?? null,
                'foto_perfil' => $validated['foto_perfil'] ?? null,
            ], function($v){ return !is_null($v); }));

            $user->save();

            $fotoUrl = $user->foto_perfil ? (Storage::disk('public')->url($user->foto_perfil)) : null;

            return response()->json(['success' => true, 'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'telefono' => $user->telefono,
                'edad' => $user->edad,
                'sexo' => $user->sexo,
                'biografia' => $user->biografia,
                'direccion' => $user->direccion,
                'latitud' => $user->latitud,
                'longitud' => $user->longitud,
                'redes_sociales' => $user->redes_sociales,
                'foto_perfil_url' => $fotoUrl,
            ]]);
        } catch (\Exception $e) {
            \Log::error('Failed to update profile: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update profile'], 500);
        }
    }

    /**
     * Return a JSON representation of a servicio including images, proveedor profile, zonas and opiniones.
     */
    public function showJson($id)
    {
        $svc = Servicio::with(['imagenes','proveedor.perfilProveedor','zonasCobertura','categoria'])->findOrFail($id);

        $images = $svc->imagenes->map(function($img) {
            $url = $img->url_imagen;
            if (!$url) return null;
            return \Illuminate\Support\Str::startsWith($url, ['http://','https://']) ? $url : asset('storage/'.ltrim($url,'/'));
        })->filter()->values();

        $prov = $svc->proveedor;
        $provider = null;
            if ($prov) {
            $provider = [
                'id' => $prov->id,
                'name' => $prov->name,
                'email' => $prov->email,
                'telefono' => $prov->telefono ?? null,
                'perfil' => $prov->perfilProveedor ? [
                    'empresa' => $prov->perfilProveedor->empresa ?? null,
                    'contacto_telefono' => $prov->perfilProveedor->contacto_telefono ?? null,
                    'descripcion' => $prov->perfilProveedor->descripcion ?? null,
                    'sitio_web' => $prov->perfilProveedor->sitio_web ?? null,
                    'foto_empresa' => $prov->perfilProveedor->foto_empresa ?? null,
                ] : null,
            ];
        }

        // opiniones: join solicitud_servicio -> opiniones_servicio, attach user info
        $opinions = DB::table('opiniones_servicio')
            ->join('solicitud_servicio','opiniones_servicio.fk_id_solicitud','=','solicitud_servicio.id_solicitud')
            ->where('solicitud_servicio.fk_id_servicio', $id)
            ->join('users','opiniones_servicio.fk_id_user','=','users.id')
            ->select('opiniones_servicio.calificacion','opiniones_servicio.comentario','opiniones_servicio.created_at','users.id as user_id','users.name as user_name')
            ->orderBy('opiniones_servicio.created_at','desc')
            ->get();

        $avg = $opinions->avg('calificacion') ? round($opinions->avg('calificacion'), 2) : null;

        // zonas (include direccion for frontend display)
        $zonas = $svc->zonasCobertura->map(function($z){ return [
            'lat' => $z->latitud,
            'lng' => $z->longitud,
            'radio_km' => $z->radio_km ?? null,
            'direccion' => $z->direccion ?? null,
        ]; })->values();

        // compute canonical provider user id (prefer perfil -> user_id)
        $providerUserId = null;
        if ($svc->fk_id_perfil_proveedor) {
            $providerUserId = DB::table('perfiles_proveedor')->where('id', $svc->fk_id_perfil_proveedor)->value('user_id');
        }
        if (!$providerUserId) {
            $providerUserId = $svc->fk_id_user ?? null;
        }

        $meta = [
            'provider_user_id' => $providerUserId,
            'is_owner' => Auth::check() ? (Auth::id() === $providerUserId) : false,
            'active_role' => session('active_role') ?? null,
            'viewer' => [
                'authenticated' => Auth::check(),
                'has_anfitrion' => Auth::check() ? (Auth::user()->roles()->whereRaw('LOWER(nombre) = ?', ['anfitrion'])->exists()) : false,
            ],
        ];

        return response()->json([
            'servicio' => [
                'id' => $svc->id_servicio,
                'nombre' => $svc->nombre,
                'descripcion' => $svc->descripcion,
                'categoria' => $svc->categoria?->nombre ?? null,
                'tipo_cotizacion' => $svc->tipo_cotizacion ?? 'por_invitados',
                'precio' => (float) $svc->precio,
                'invitados_min' => $svc->invitados_min,
                'invitados_max' => $svc->invitados_max,
                'duracion_fija_horas' => $svc->duracion_fija_horas,
                'duracion_min_horas' => $svc->duracion_min_horas,
                'duracion_max_horas' => $svc->duracion_max_horas,
                'anticipacion_valor' => $svc->anticipacion_valor,
                'anticipacion_unidad' => $svc->anticipacion_unidad,
                'recuperacion_valor' => $svc->recuperacion_valor,
                'recuperacion_unidad' => $svc->recuperacion_unidad,
                'eventos_simultaneos' => $svc->eventos_simultaneos,
                'incluye_transporte' => $svc->incluye_transporte,
                'estado' => $svc->estado,
                'calificacion' => $svc->calificacion,
                'total_reservas' => $svc->total_reservas,
            ],
            'images' => $images,
            'provider' => $provider,
            'zonas' => $zonas,
            'opiniones' => $opinions,
            'rating' => ['average' => $avg, 'count' => $opinions->count()],
            'meta' => $meta,
        ]);
    }

    /**
     * Return availability counts per date for a servicio within a date range.
     * Query params: start=YYYY-MM-DD, end=YYYY-MM-DD
     */
    public function availability(Request $request, $id)
    {
        $svc = Servicio::findOrFail($id);

        $start = $request->query('start') ? Carbon::parse($request->query('start'))->startOfDay() : Carbon::today()->startOfMonth();
        $end = $request->query('end') ? Carbon::parse($request->query('end'))->endOfDay() : (clone $start)->endOfMonth();

        // Aggregate cantidad per event date for this servicio within the requested range
        $rows = DB::table('solicitud_servicio')
            ->join('evento', 'solicitud_servicio.fk_id_evento', '=', 'evento.id_evento')
            ->where('solicitud_servicio.fk_id_servicio', $id)
            ->whereBetween('evento.fecha_evento', [$start->toDateString(), $end->toDateString()])
            // exclude clearly non-blocking states (rechazada, cancelado)
            ->whereNotIn('solicitud_servicio.estado', ['rechazada','cancelado'])
            ->selectRaw('evento.fecha_evento as fecha, SUM(solicitud_servicio.cantidad) as total')
            ->groupBy('evento.fecha_evento')
            ->get()
            ->pluck('total', 'fecha')
            ->toArray();

        // Helper: convert unidad/count to days (approximate months as 30 days)
        $toDays = function($valor, $unidad){
            $v = intval($valor ?? 0);
            if (!$v) return 0;
            switch($unidad){
                case 'dias': return $v;
                case 'semanas': return $v * 7;
                case 'meses': return $v * 30;
                default: return $v;
            }
        };

        $recDays = $toDays($svc->recuperacion_valor, $svc->recuperacion_unidad);
        $antiDays = $toDays($svc->anticipacion_valor, $svc->anticipacion_unidad);

        // build full date map for response
        $dates = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)){
            $d = $cursor->toDateString();
            $count = array_key_exists($d, $rows) ? intval($rows[$d]) : 0;
            $dates[$d] = [ 'count' => $count, 'status' => 'available' ];
            $cursor->addDay();
        }

        // Mark statuses: full / partial
        $capacity = intval($svc->eventos_simultaneos ?? 1);
        foreach ($dates as $d => &$info){
            if ($info['count'] >= $capacity) {
                $info['status'] = 'full';
            } else if ($info['count'] > 0 && $info['count'] < $capacity) {
                $info['status'] = 'partial';
            } else {
                $info['status'] = 'available';
            }
        }

        // Apply recovery window blocks: any date within recDays of an existing booking should be considered blocked
        if ($recDays > 0) {
            foreach ($rows as $bookedDate => $total) {
                if (intval($total) <= 0) continue;
                $center = Carbon::parse($bookedDate);
                $from = $center->copy()->subDays($recDays)->startOfDay();
                $to = $center->copy()->addDays($recDays)->endOfDay();
                $cursor = $from->copy();
                while ($cursor->lte($to)){
                    $s = $cursor->toDateString();
                    if (isset($dates[$s])){
                        // Do not overwrite full status, but mark others as blocked_by_recovery
                        if ($dates[$s]['status'] !== 'full') $dates[$s]['status'] = 'blocked_by_recovery';
                    }
                    $cursor->addDay();
                }
            }
        }

        // Apply anticipacion: dates earlier than today + anticipacion are not allowed to book
        $minDate = Carbon::today()->addDays($antiDays)->toDateString();
        foreach ($dates as $d => &$info2){
            if ($d < $minDate) {
                $info2['status'] = 'too_soon';
            }
        }

        return response()->json([
            'service' => [
                'id' => $svc->id_servicio,
                'eventos_simultaneos' => $capacity,
                'recuperacion_valor' => $svc->recuperacion_valor,
                'recuperacion_unidad' => $svc->recuperacion_unidad,
                'anticipacion_valor' => $svc->anticipacion_valor,
                'anticipacion_unidad' => $svc->anticipacion_unidad,
            ],
            'availability' => $dates,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ]);
    }

    /**
     * Return solicitudes (solicitud_servicio) for a given evento.
     * Response: { solicitudes: [...], stats: { confirmed_total, estimated_total, providers_contacted } }
     */
    public function solicitudes(Request $request, $id)
    {
        try {
            $rows = DB::table('solicitud_servicio')
                ->where('solicitud_servicio.fk_id_evento', $id)
                ->leftJoin('servicios', 'solicitud_servicio.fk_id_servicio', '=', 'servicios.id_servicio')
                ->leftJoin('perfiles_proveedor', 'servicios.fk_id_perfil_proveedor', '=', 'perfiles_proveedor.id')
                ->select(
                    'solicitud_servicio.id_solicitud',
                    'solicitud_servicio.fk_id_evento',
                    'solicitud_servicio.fk_id_servicio',
                    'solicitud_servicio.cantidad',
                    'solicitud_servicio.subtotal',
                    'solicitud_servicio.tipo_cotizacion',
                    'solicitud_servicio.estado',
                    'solicitud_servicio.created_at as solicitud_created_at',
                    'servicios.nombre as servicio_nombre',
                    'servicios.fk_id_perfil_proveedor',
                    'servicios.fk_id_user as servicio_user_id',
                    'perfiles_proveedor.user_id as perfil_user_id',
                    'perfiles_proveedor.empresa as perfil_empresa'
                )
                ->orderBy('solicitud_servicio.created_at', 'desc')
                ->get();

            // collect provider user ids so we can fetch provider names in batch
            $providerIds = [];
            $solicitudes = $rows->map(function($r) use (&$providerIds){
                // determine provider user id: prefer perfil->user_id else servicio_user_id
                $provider_user_id = $r->perfil_user_id ?? $r->servicio_user_id ?? null;
                if ($provider_user_id) $providerIds[] = $provider_user_id;
                return [
                    'id_solicitud' => $r->id_solicitud,
                    'fk_id_evento' => $r->fk_id_evento,
                    'fk_id_servicio' => $r->fk_id_servicio,
                    'servicio_nombre' => $r->servicio_nombre,
                    'cantidad' => (int) $r->cantidad,
                    'subtotal' => (float) $r->subtotal,
                    'tipo_cotizacion' => $r->tipo_cotizacion,
                    'estado' => $r->estado,
                    'created_at' => $r->solicitud_created_at,
                    'provider_user_id' => $provider_user_id,
                    'provider_empresa' => $r->perfil_empresa ?? null,
                ];
            })->toArray();

            // Fetch provider user names for the collected ids
            $providerNamesMap = [];
            $providerIds = array_values(array_unique(array_filter($providerIds)));
            if (!empty($providerIds)){
                $users = DB::table('users')->whereIn('id', $providerIds)->select('id','name')->get();
                foreach ($users as $u) $providerNamesMap[$u->id] = $u->name;
            }

            // attach provider_name where possible
            foreach ($solicitudes as &$s){
                $s['provider_name'] = $s['provider_user_id'] ? ($providerNamesMap[$s['provider_user_id']] ?? null) : null;
                // prefer empresa when available
                $s['provider_display'] = $s['provider_empresa'] ?? $s['provider_name'] ?? null;
            }

            // compute stats
            $confirmedTotal = 0.0;
            $estimatedTotal = 0.0;
            $providerIds = [];
            foreach ($solicitudes as $s) {
                if (!empty($s['provider_user_id'])) $providerIds[] = $s['provider_user_id'];
                // confirmed: estado == 'aceptada' AND tipo_cotizacion == 'reservacion'
                if (strtolower($s['estado']) === 'aceptada' && strtolower($s['tipo_cotizacion']) === 'reservacion') {
                    $confirmedTotal += floatval($s['subtotal']);
                }
                // estimated: estado == 'cotizando'
                if (strtolower($s['estado']) === 'cotizando') {
                    $estimatedTotal += floatval($s['subtotal']);
                }
            }
            $providersCount = count(array_unique(array_filter($providerIds, function($v){ return !is_null($v) && $v !== ''; })));

            $stats = [
                'confirmed_total' => round($confirmedTotal, 2),
                'estimated_total' => round($estimatedTotal, 2),
                'providers_contacted' => $providersCount,
                'solicitudes_count' => count($solicitudes),
            ];

            return response()->json(['solicitudes' => $solicitudes, 'stats' => $stats]);
        } catch (\Exception $e) {
            Log::error('Failed to load solicitudes for evento '.$id.': '.$e->getMessage());
            return response()->json(['error' => 'No se pudieron obtener las solicitudes'], 500);
        }
    }

    /** Toggle favorito for the authenticated user (AJAX) */
    public function toggleFavorito(Request $request)
    {
        if (!Auth::check()) return response()->json(['error' => 'Unauthorized'], 401);
        $serviceId = $request->input('service_id');
        if (!$serviceId) return response()->json(['error' => 'service_id required'], 422);

        $userId = Auth::id();
        $exists = DB::table('favoritos')
            ->where('fk_id_user', $userId)
            ->where('fk_id_servicio', $serviceId)
            ->exists();

        if ($exists) {
            DB::table('favoritos')
                ->where('fk_id_user', $userId)
                ->where('fk_id_servicio', $serviceId)
                ->delete();
            return response()->json(['favorito' => false]);
        } else {
            DB::table('favoritos')->insert([
                'fk_id_user' => $userId,
                'fk_id_servicio' => $serviceId,
                'nombre_coleccion' => 'Mis favoritos',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            return response()->json(['favorito' => true]);
        }
    }

    /** Show the authenticated user's favoritos page */
    public function favoritos(Request $request)
    {
        if (!Auth::check()) return redirect()->route('login');

        $userId = Auth::id();
        $favoriteIds = DB::table('favoritos')->where('fk_id_user', $userId)->pluck('fk_id_servicio')->toArray();

        // Load favorite services with related data
        $allServicios = collect();
        if (!empty($favoriteIds)) {
            $allServicios = Servicio::with(['categoria','imagenes','proveedor','zonasCobertura'])
                ->whereIn('id_servicio', $favoriteIds)
                ->latest()
                ->get();
        }

        // Optional location filtering (same logic as categoria)
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        $RADIUS_KM = 50;
        $filteredServicios = collect();
        if ($lat && $lng) {
            foreach ($allServicios as $svc) {
                foreach ($svc->zonasCobertura as $zona) {
                    if (!$zona->latitud || !$zona->longitud) continue;
                    $distance = $this->haversine($lat, $lng, $zona->latitud, $zona->longitud);
                    if ($distance <= $RADIUS_KM) {
                        $filteredServicios->push($svc);
                        break;
                    }
                }
            }
        } else {
            $filteredServicios = $allServicios;
        }

        // Paginate
        $perPage = 24;
        $page = $request->query('page', 1);
        $servicios = new \Illuminate\Pagination\LengthAwarePaginator(
            $filteredServicios->forPage($page, $perPage),
            $filteredServicios->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Build map points aggregated by provider + zona
        $points = [];
        foreach ($filteredServicios as $svc) {
            $providerId = $svc->fk_id_user ?? null;
            if (!$providerId) continue;
            foreach ($svc->zonasCobertura as $zona) {
                if (!$zona->latitud || !$zona->longitud) continue;
                $key = $providerId . '_' . round($zona->latitud, 6) . '_' . round($zona->longitud, 6);
                if (!isset($points[$key])) {
                    $points[$key] = [
                        'provider_id' => $providerId,
                        'lat' => (float)$zona->latitud,
                        'lng' => (float)$zona->longitud,
                        'services' => [],
                    ];
                }
                $alreadyAdded = false;
                foreach ($points[$key]['services'] as $s) {
                    if ($s['id'] === $svc->id_servicio) { $alreadyAdded = true; break; }
                }
                if (!$alreadyAdded) {
                    $firstImg = optional($svc->imagenes->first());
                    $imgUrl = $firstImg ? $firstImg->url_imagen : null;
                    $imgSrc = $imgUrl ? (\Illuminate\Support\Str::startsWith($imgUrl, ['http://','https://']) ? $imgUrl : asset('storage/'.ltrim($imgUrl,'/'))) : null;
                    $points[$key]['services'][] = [
                        'id' => $svc->id_servicio,
                        'name' => $svc->nombre,
                        'image' => $imgSrc,
                    ];
                }
            }
        }

        $categorias = Categoria::orderBy('nombre')->get(['id_categoria','nombre']);

        // mark favorites (they are favorites by definition)
        foreach ($filteredServicios as $svc) { $svc->es_favorito = true; }

        // Synthetic category object so the categoria view can be reused
        $categoria = (object)['id_categoria' => 0, 'nombre' => 'Favoritos'];

        return view('evify.categoria', [
            'categoria' => $categoria,
            'servicios' => $servicios,
            'mapPoints' => array_values($points),
            'categorias' => $categorias,
            'filters' => [
                'servicio' => $request->query('servicio'),
                'fecha' => $request->query('fecha'),
                'lugar' => $request->query('lugar'),
                'lat' => $lat,
                'lng' => $lng,
            ],
        ]);
    }
}
