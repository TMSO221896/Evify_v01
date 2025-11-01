<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Idioma;
use Illuminate\Http\Request;

class IdiomaController extends Controller
{
    public function index(Request $request)
    {
        $query = Idioma::query();

        // Búsqueda por nombre
        if ($request->filled('q')) {
            $query->where('nombre', 'like', '%' . $request->q . '%');
        }

        $idiomas = $query->orderBy('nombre', 'asc')->paginate(15);

        return response()->json($idiomas);
    }

    public function show($id)
    {
        $idioma = Idioma::findOrFail($id);
        return response()->json($idioma);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:idiomas,nombre',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres',
            'nombre.unique' => 'Este idioma ya existe',
        ]);

        $idioma = Idioma::create($validated);

        return response()->json($idioma, 201);
    }

    public function update(Request $request, $id)
    {
        $idioma = Idioma::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:idiomas,nombre,' . $id . ',id_idioma',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres',
            'nombre.unique' => 'Este idioma ya existe',
        ]);

        $idioma->update($validated);

        return response()->json($idioma);
    }

    public function destroy($id)
    {
        $idioma = Idioma::findOrFail($id);
        $idioma->delete();

        return response()->json(['message' => 'Idioma eliminado'], 200);
    }
}
