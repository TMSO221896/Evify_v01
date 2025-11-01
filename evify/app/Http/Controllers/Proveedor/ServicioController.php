<?php

namespace App\Http\Controllers\Proveedor;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use App\Models\PerfilesProveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServicioController extends Controller
{
    /**
     * Get all servicios for the authenticated proveedor
     */
    public function index(Request $request)
    {
        $perfil = PerfilesProveedor::where('user_id', auth()->id())->first();
        $perfilId = $perfil ? $perfil->id : null;

        $query = Servicio::with(['categoria', 'imagenes'])
            ->when($perfilId, function ($q) use ($perfilId) {
                return $q->where('fk_id_perfil_proveedor', $perfilId);
            })
            ->when(!$perfilId, function ($q) {
                // fallback to fk_id_user if no perfil found
                return $q->where('fk_id_user', auth()->id());
            });

        // Search
        if ($search = $request->query('q')) {
            $query->where('nombre', 'like', "%{$search}%");
        }

        // Filter by status
        if ($estado = $request->query('estado')) {
            $query->where('estado', $estado);
        }

        $servicios = $query->orderBy('created_at', 'desc')
            ->paginate(12);

        // Transform data to include categoria_nombre
        $servicios->getCollection()->transform(function ($servicio) {
            return [
                'id_servicio' => $servicio->id_servicio,
                'nombre' => $servicio->nombre,
                'descripcion' => $servicio->descripcion,
                'precio' => $servicio->precio,
                'estado' => $servicio->estado,
                'calificacion' => $servicio->calificacion,
                'total_reservas' => $servicio->total_reservas,
                'categoria_nombre' => $servicio->categoria ? $servicio->categoria->nombre : null,
                'imagenes' => $servicio->imagenes->map(function ($imagen) {
                    return [
                        'id_imagen' => $imagen->id_imagen,
                        'url_imagen' => $imagen->url_imagen,
                        'descripcion' => $imagen->descripcion,
                    ];
                }),
                'created_at' => $servicio->created_at,
            ];
        });

        return response()->json($servicios);
    }

    /**
     * Show a single servicio
     */
    public function show($id)
    {
        $perfil = PerfilesProveedor::where('user_id', auth()->id())->first();
        $perfilId = $perfil ? $perfil->id : null;

        $servicio = Servicio::with(['categoria', 'imagenes', 'zonasCobertura'])
            ->where('id_servicio', $id)
            ->when($perfilId, function ($q) use ($perfilId) {
                return $q->where('fk_id_perfil_proveedor', $perfilId);
            })
            ->when(!$perfilId, function ($q) {
                return $q->where('fk_id_user', auth()->id());
            })
            ->firstOrFail();

        return response()->json($servicio);
    }

    /**
     * Create a new servicio
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fk_id_categoria' => 'required|exists:categorias,id_categoria',
            'nombre' => 'required|string|max:150',
            'descripcion' => 'required|string',
            'tipo_cotizacion' => 'required|in:por_invitados,por_horas',
            'precio' => 'required|numeric|min:0',
            'anticipacion_valor' => 'required|integer|min:1',
            'anticipacion_unidad' => 'required|in:dias,semanas,meses',
            'recuperacion_valor' => 'nullable|integer|min:1',
            'recuperacion_unidad' => 'nullable|in:dias,semanas,meses',
            'eventos_simultaneos' => 'required|integer|min:1',
            'incluye_transporte' => 'boolean',
            'invitados_min' => 'nullable|integer|min:1',
            'invitados_max' => 'nullable|integer|min:1',
            'duracion_fija_horas' => 'nullable|integer|min:1',
            'duracion_min_horas' => 'nullable|integer|min:1',
            'duracion_max_horas' => 'nullable|integer|min:1',
            'zonas' => 'nullable|array',
            'zonas.*.direccion' => 'required_with:zonas|string',
            'zonas.*.latitud' => 'required_with:zonas|numeric',
            'zonas.*.longitud' => 'required_with:zonas|numeric',
            'imagenes' => 'nullable|array|max:5',
            'imagenes.*' => 'file|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        // Generate unique 6-character ID
        do {
            $id = Str::upper(Str::random(6));
        } while (Servicio::where('id_servicio', $id)->exists());

    $validated['id_servicio'] = $id;
    $validated['fk_id_user'] = auth()->id();
    // attach provider profile id when available
    $perfil = PerfilesProveedor::firstOrCreate(['user_id' => auth()->id()]);
    $validated['fk_id_perfil_proveedor'] = $perfil->id;
        // Estado por defecto: activo (en_revision lo establece solo admin)
        $validated['estado'] = 'activo';

    $servicio = Servicio::create($validated);

        // Zonas de cobertura
        if (!empty($validated['zonas'])) {
            foreach ($validated['zonas'] as $zona) {
                $servicio->zonasCobertura()->create([
                    'direccion' => $zona['direccion'],
                    'latitud' => $zona['latitud'],
                    'longitud' => $zona['longitud'],
                ]);
            }
        }

        // Imágenes en orden (máx 5; la primera será portada)
        if ($request->hasFile('imagenes')) {
            $files = $request->file('imagenes');
            $files = array_slice($files, 0, 5);
            foreach ($files as $idx => $file) {
                $path = $file->store('servicios', 'public');
                $servicio->imagenes()->create([
                    'url_imagen' => $path,
                    'descripcion' => $servicio->nombre.' - Imagen '.($idx+1),
                    'orden' => $idx,
                ]);
            }
        }

        return response()->json([
            'message' => 'Servicio creado exitosamente',
            'servicio' => $servicio->load(['categoria','imagenes','zonasCobertura']),
        ], 201);
    }

    /**
     * Update a servicio
     */
    public function update(Request $request, $id)
    {
        $perfil = PerfilesProveedor::where('user_id', auth()->id())->first();
        $perfilId = $perfil ? $perfil->id : null;

        $servicio = Servicio::where('id_servicio', $id)
            ->when($perfilId, function ($q) use ($perfilId) {
                return $q->where('fk_id_perfil_proveedor', $perfilId);
            })
            ->when(!$perfilId, function ($q) {
                return $q->where('fk_id_user', auth()->id());
            })
            ->firstOrFail();

        $validated = $request->validate([
            'fk_id_categoria' => 'sometimes|exists:categorias,id_categoria',
            'nombre' => 'sometimes|string|max:150',
            'descripcion' => 'sometimes|string',
            'tipo_cotizacion' => 'sometimes|in:por_invitados,por_horas',
            'precio' => 'sometimes|numeric|min:0',
            'anticipacion_valor' => 'sometimes|integer|min:1',
            'anticipacion_unidad' => 'sometimes|in:dias,semanas,meses',
            'recuperacion_valor' => 'nullable|integer|min:1',
            'recuperacion_unidad' => 'nullable|in:dias,semanas,meses',
            'eventos_simultaneos' => 'sometimes|integer|min:1',
            'incluye_transporte' => 'boolean',
            'invitados_min' => 'nullable|integer|min:1',
            'invitados_max' => 'nullable|integer|min:1',
            'duracion_fija_horas' => 'nullable|integer|min:1',
            'duracion_min_horas' => 'nullable|integer|min:1',
            'duracion_max_horas' => 'nullable|integer|min:1',
            'orden_existentes' => 'nullable|string', // JSON array of image IDs
        ]);

        $servicio->update($validated);

        // Reordenar imágenes existentes si se envía orden_existentes
        if (!empty($validated['orden_existentes'])) {
            $ids = json_decode($validated['orden_existentes'], true);
            if (is_array($ids)) {
                foreach ($ids as $index => $imgId) {
                    $servicio->imagenes()->where('id_imagen', $imgId)->update(['orden' => $index]);
                }
            }
        }

        // Agregar nuevas imágenes si vienen (respetando límite 5)
        if ($request->hasFile('imagenes')) {
            $currentCount = $servicio->imagenes()->count();
            $incoming = count($request->file('imagenes'));
            if ($currentCount + $incoming > 5) {
                return response()->json([
                    'message' => 'Puedes tener máximo 5 imágenes por servicio.'
                ], 422);
            }
            $maxOrden = $servicio->imagenes()->max('orden');
            $orden = is_null($maxOrden) ? 0 : ($maxOrden + 1);
            foreach ($request->file('imagenes') as $file) {
                $path = $file->store('servicios', 'public');
                $servicio->imagenes()->create([
                    'url_imagen' => $path,
                    'descripcion' => $servicio->nombre.' - Imagen '.($orden + 1),
                    'orden' => $orden,
                ]);
                $orden++;
            }
        }

        return response()->json([
            'message' => 'Servicio actualizado exitosamente',
            'servicio' => $servicio,
        ]);
    }

    /** Toggle estado activo/inactivo */
    public function updateEstado(Request $request, $id)
    {
        $perfil = PerfilesProveedor::where('user_id', auth()->id())->first();
        $perfilId = $perfil ? $perfil->id : null;

        $servicio = Servicio::where('id_servicio', $id)
            ->when($perfilId, function ($q) use ($perfilId) {
                return $q->where('fk_id_perfil_proveedor', $perfilId);
            })
            ->when(!$perfilId, function ($q) {
                return $q->where('fk_id_user', auth()->id());
            })
            ->firstOrFail();

        $data = $request->validate([
            'estado' => 'required|in:activo,inactivo',
        ]);

        $servicio->estado = $data['estado'];
        $servicio->save();

        return response()->json([
            'message' => 'Estado actualizado',
            'estado' => $servicio->estado,
        ]);
    }

    /**
     * Delete a servicio
     */
    public function destroy($id)
    {
        $servicio = Servicio::where('id_servicio', $id)
            ->where('fk_id_user', auth()->id())
            ->firstOrFail();

        $servicio->delete();

        return response()->json([
            'message' => 'Servicio eliminado exitosamente',
        ]);
    }
}
