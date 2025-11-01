<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Caracteristica;
use Illuminate\Http\Request;

class CaracteristicaController extends Controller
{
    public function index(Request $request)
    {
        $query = Caracteristica::query();

        // Búsqueda por nombre
        if ($request->filled('q')) {
            $query->where('nombre', 'like', '%' . $request->q . '%');
        }

        $caracteristicas = $query->orderBy('nombre', 'asc')->paginate(15);

        return response()->json($caracteristicas);
    }

    public function show($id)
    {
        $caracteristica = Caracteristica::findOrFail($id);
        return response()->json($caracteristica);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:caracteristicas,nombre',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres',
            'nombre.unique' => 'Esta característica ya existe',
        ]);

        $caracteristica = Caracteristica::create($validated);

        return response()->json($caracteristica, 201);
    }

    public function update(Request $request, $id)
    {
        $caracteristica = Caracteristica::findOrFail($id);

        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:caracteristicas,nombre,' . $id . ',id_caracteristica',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'nombre.max' => 'El nombre no puede exceder 100 caracteres',
            'nombre.unique' => 'Esta característica ya existe',
        ]);

        $caracteristica->update($validated);

        return response()->json($caracteristica);
    }

    public function destroy($id)
    {
        $caracteristica = Caracteristica::findOrFail($id);
        $caracteristica->delete();

        return response()->json(['message' => 'Característica eliminada'], 200);
    }
}
