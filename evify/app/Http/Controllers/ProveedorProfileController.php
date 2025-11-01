<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\PerfilesProveedor;

class ProveedorProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        if (!$user) return response()->json(['error' => 'No autorizado'], 401);

        $validated = $request->validate([
            'empresa' => 'nullable|string|max:150',
            'anios_experiencia' => 'nullable|integer|min:0',
            'contacto_telefono' => 'nullable|string|max:30',
            'descripcion' => 'nullable|string',
            'sitio_web' => 'nullable|url|max:255',
            'direccion' => 'nullable|string|max:255',
            'latitud' => 'nullable|numeric',
            'longitud' => 'nullable|numeric',
            'fk_id_politica_pago' => 'nullable|integer|exists:catalogo_politicas_pago,id_politica_pago',
            'fk_id_politica_cancelacion' => 'nullable|integer|exists:catalogo_politicas_cancelacion,id_politica_cancelacion',
            'estado_verificacion' => 'nullable|in:no_verificado,en_proceso,verificado',
            'foto_empresa' => 'nullable|file|image|max:4096',
        ]);

        // ensure profile exists
        $perfil = PerfilesProveedor::firstOrNew(['user_id' => $user->id]);

        // assign scalar fields
        $fields = [
            'empresa','anios_experiencia','contacto_telefono','descripcion','sitio_web','direccion','latitud','longitud','fk_id_politica_pago','fk_id_politica_cancelacion','estado_verificacion'
        ];
        foreach ($fields as $f) {
            if ($request->has($f)) $perfil->{$f} = $request->input($f);
        }

        // handle foto upload
        if ($request->hasFile('foto_empresa')) {
            $file = $request->file('foto_empresa');
            // store in public disk under perfiles_proveedor
            $path = $file->store('perfiles_proveedor', 'public');
            if ($path) {
                $perfil->foto_empresa = $path;
            }
        }

        $perfil->user_id = $user->id;
        $perfil->save();

        $perfil->refresh();

        $foto_url = $perfil->foto_empresa ? asset('storage/' . ltrim($perfil->foto_empresa, '/')) : null;

        return response()->json([
            'success' => true,
            'perfil' => $perfil,
            'foto_url' => $foto_url,
        ]);
    }
}
