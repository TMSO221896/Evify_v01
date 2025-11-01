<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServicioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $servicios = Servicio::where('fk_id_user', Auth::id())
            ->with(['categoria', 'imagenes'])
            ->latest()
            ->get();

        return response()->json($servicios);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'fk_id_categoria' => 'required|exists:categorias,id_categoria',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'tipo_cotizacion' => 'required|in:por_invitados,por_horas',
            'precio' => 'required|numeric|min:0',
            'invitados_min' => 'nullable|integer|min:1',
            'invitados_max' => 'nullable|integer|min:1',
            'tipo_duracion' => 'required|in:fija,rango',
            'duracion_fija' => 'nullable|integer|min:1',
            'duracion_min' => 'nullable|integer|min:1',
            'duracion_max' => 'nullable|integer|min:1',
            'duracion_unidad' => 'nullable|in:minutos,horas,dias',
            'anticipacion_valor' => 'nullable|integer|min:1',
            'anticipacion_unidad' => 'nullable|in:horas,dias,semanas',
            'recuperacion_valor' => 'nullable|integer|min:1',
            'recuperacion_unidad' => 'nullable|in:horas,dias,semanas',
            'eventos_simultaneos' => 'nullable|integer|min:1',
            'incluye_transporte' => 'nullable|boolean',
            'zonas' => 'nullable|array',
            'zonas.*.direccion' => 'required|string',
            'zonas.*.latitud' => 'required|numeric',
            'zonas.*.longitud' => 'required|numeric',
            'imagenes' => 'nullable|array',
            'imagenes.*' => 'image|mimes:jpeg,png,jpg|max:2048',
        ]);

        // Generate unique 6-character folio
        do {
            $folio = strtoupper(Str::random(6));
        } while (Servicio::where('id_servicio', $folio)->exists());

        // Create service
        $servicio = Servicio::create([
            'id_servicio' => $folio,
            'fk_id_user' => Auth::id(),
            'fk_id_categoria' => $validated['fk_id_categoria'],
            'nombre' => $validated['nombre'],
            'descripcion' => $validated['descripcion'] ?? null,
            'tipo_cotizacion' => $validated['tipo_cotizacion'],
            'precio' => $validated['precio'],
            'invitados_min' => $validated['invitados_min'] ?? null,
            'invitados_max' => $validated['invitados_max'] ?? null,
            'tipo_duracion' => $validated['tipo_duracion'],
            'duracion_fija' => $validated['duracion_fija'] ?? null,
            'duracion_min' => $validated['duracion_min'] ?? null,
            'duracion_max' => $validated['duracion_max'] ?? null,
            'duracion_unidad' => $validated['duracion_unidad'] ?? null,
            'anticipacion_valor' => $validated['anticipacion_valor'] ?? null,
            'anticipacion_unidad' => $validated['anticipacion_unidad'] ?? null,
            'recuperacion_valor' => $validated['recuperacion_valor'] ?? null,
            'recuperacion_unidad' => $validated['recuperacion_unidad'] ?? null,
            'eventos_simultaneos' => $validated['eventos_simultaneos'] ?? 1,
            'incluye_transporte' => $validated['incluye_transporte'] ?? false,
            'estado' => 'activo',
        ]);

        // Create coverage zones
        if (!empty($validated['zonas'])) {
            foreach ($validated['zonas'] as $zona) {
                $servicio->zonasCobertura()->create([
                    'direccion' => $zona['direccion'],
                    'latitud' => $zona['latitud'],
                    'longitud' => $zona['longitud'],
                ]);
            }
        }

        // Upload and create images
        if (!empty($validated['imagenes'])) {
            foreach ($validated['imagenes'] as $index => $imagen) {
                $path = $imagen->store('servicios', 'public');
                $servicio->imagenes()->create([
                    'url_imagen' => $path,
                    'descripcion' => $validated['nombre'] . ' - Imagen ' . ($index + 1),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Servicio creado exitosamente',
            'servicio' => $servicio->load(['categoria', 'imagenes', 'zonasCobertura'])
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Servicio $servicio)
    {
        // Verify ownership
        if ($servicio->fk_id_user !== Auth::id()) {
            abort(403);
        }

        return response()->json($servicio->load(['categoria', 'imagenes', 'zonasCobertura']));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Servicio $servicio)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Servicio $servicio)
    {
        // Verify ownership
        if ($servicio->fk_id_user !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'fk_id_categoria' => 'required|exists:categorias,id_categoria',
            'nombre' => 'required|string|max:255',
            'descripcion' => 'nullable|string',
            'tipo_cotizacion' => 'required|in:por_invitados,por_horas',
            'precio' => 'required|numeric|min:0',
            'invitados_min' => 'nullable|integer|min:1',
            'invitados_max' => 'nullable|integer|min:1',
            'tipo_duracion' => 'required|in:fija,rango',
            'duracion_fija' => 'nullable|integer|min:1',
            'duracion_min' => 'nullable|integer|min:1',
            'duracion_max' => 'nullable|integer|min:1',
            'duracion_unidad' => 'nullable|in:minutos,horas,dias',
            'anticipacion_valor' => 'nullable|integer|min:1',
            'anticipacion_unidad' => 'nullable|in:horas,dias,semanas',
            'recuperacion_valor' => 'nullable|integer|min:1',
            'recuperacion_unidad' => 'nullable|in:horas,dias,semanas',
            'eventos_simultaneos' => 'nullable|integer|min:1',
            'incluye_transporte' => 'nullable|boolean',
        ]);

        $servicio->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Servicio actualizado exitosamente',
            'servicio' => $servicio->load(['categoria', 'imagenes', 'zonasCobertura'])
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Servicio $servicio)
    {
        // Verify ownership
        if ($servicio->fk_id_user !== Auth::id()) {
            abort(403);
        }

        // Delete associated images from storage
        foreach ($servicio->imagenes as $imagen) {
            Storage::disk('public')->delete($imagen->url_imagen);
        }

        // Delete service (cascades to zones and images via DB constraints)
        $servicio->delete();

        return response()->json([
            'success' => true,
            'message' => 'Servicio eliminado exitosamente'
        ]);
    }
}
