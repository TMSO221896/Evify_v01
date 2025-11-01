<?php

namespace App\Http\Controllers\Proveedor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\PerfilesProveedor;

class PerfilController extends Controller
{
    /**
     * Update or create the authenticated provider's perfil.
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        if (!$user) return response()->json(['error' => 'Unauthenticated'], 401);

        $validated = $request->validate([
            'empresa' => 'nullable|string|max:150',
            'anios_experiencia' => 'nullable|integer|min:0|max:200',
            'contacto_telefono' => 'nullable|string|max:30',
            'descripcion' => 'nullable|string',
            'estado_verificacion' => 'nullable|in:no_verificado,en_proceso,verificado',
            'sitio_web' => 'nullable|url|max:255',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
            'direccion' => 'nullable|string|max:255',
            'fk_id_politica_pago' => 'nullable|integer|exists:catalogo_politicas_pago,id_politica_pago',
            'fk_id_politica_cancelacion' => 'nullable|integer|exists:catalogo_politicas_cancelacion,id_politica_cancelacion',
            'foto_empresa' => 'nullable|file|image|max:5120',
        ]);

        try {
            // Ensure perfil exists
            $perfil = $user->perfilProveedor;
            if (!$perfil) {
                $perfil = new PerfilesProveedor();
                $perfil->user_id = $user->id;
            }

            // handle foto_empresa upload
            if ($request->hasFile('foto_empresa')) {
                $file = $request->file('foto_empresa');
                $path = $file->store('proveedores', 'public');
                $perfil->foto_empresa = $path;
            }

            // assign fields
            $perfil->empresa = $validated['empresa'] ?? $perfil->empresa;
            $perfil->anios_experiencia = $validated['anios_experiencia'] ?? $perfil->anios_experiencia;
            $perfil->contacto_telefono = $validated['contacto_telefono'] ?? $perfil->contacto_telefono;
            $perfil->descripcion = $validated['descripcion'] ?? $perfil->descripcion;
            $perfil->estado_verificacion = $validated['estado_verificacion'] ?? $perfil->estado_verificacion;
            $perfil->sitio_web = $validated['sitio_web'] ?? $perfil->sitio_web;
            $perfil->latitud = $validated['latitud'] ?? $perfil->latitud;
            $perfil->longitud = $validated['longitud'] ?? $perfil->longitud;
            $perfil->direccion = $validated['direccion'] ?? $perfil->direccion;
            $perfil->fk_id_politica_pago = $validated['fk_id_politica_pago'] ?? $perfil->fk_id_politica_pago;
            $perfil->fk_id_politica_cancelacion = $validated['fk_id_politica_cancelacion'] ?? $perfil->fk_id_politica_cancelacion;

            $perfil->save();

            $fotoUrl = $perfil->foto_empresa ? Storage::disk('public')->url($perfil->foto_empresa) : null;

            return response()->json(['success' => true, 'perfil' => [
                'empresa' => $perfil->empresa,
                'anios_experiencia' => $perfil->anios_experiencia,
                'contacto_telefono' => $perfil->contacto_telefono,
                'descripcion' => $perfil->descripcion,
                'estado_verificacion' => $perfil->estado_verificacion,
                'sitio_web' => $perfil->sitio_web,
                'latitud' => $perfil->latitud,
                'longitud' => $perfil->longitud,
                'direccion' => $perfil->direccion,
                'fk_id_politica_pago' => $perfil->fk_id_politica_pago,
                'fk_id_politica_cancelacion' => $perfil->fk_id_politica_cancelacion,
                'foto_empresa_url' => $fotoUrl,
            ]]);

        } catch (\Exception $e) {
            \Log::error('Failed to update proveedor perfil: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to update perfil'], 500);
        }
    }
}
