<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PoliticaCancelacion;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PoliticaCancelacionController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');
        $perPage = (int)($request->query('per_page', 10));
        if ($perPage <= 0 || $perPage > 100) { $perPage = 10; }

        $query = PoliticaCancelacion::query();

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nombre', 'like', "%$q%")
                    ->orWhere('descripcion', 'like', "%$q%");
            });
        }
        if ($estado) {
            $query->where('estado', $estado);
        }

        $query->orderByDesc('created_at');

        $result = $query->paginate($perPage);
        return response()->json($result);
    }

    public function show($id)
    {
        $policy = PoliticaCancelacion::findOrFail($id);
        return response()->json($policy);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required','string','max:150'],
            'dias_anticipacion_minimos' => ['required','integer','min:0'],
            'porcentaje_reembolso' => ['required','integer','min:0','max:100'],
            'descripcion' => ['nullable','string'],
            'estado' => ['nullable','in:activo,inactivo'],
        ]);
        if (!isset($data['estado'])) { $data['estado'] = 'activo'; }

        $policy = PoliticaCancelacion::create($data);
        return response()->json($policy, Response::HTTP_CREATED);
    }

    public function update(Request $request, $id)
    {
        $policy = PoliticaCancelacion::findOrFail($id);
        $data = $request->validate([
            'nombre' => ['sometimes','required','string','max:150'],
            'dias_anticipacion_minimos' => ['sometimes','required','integer','min:0'],
            'porcentaje_reembolso' => ['sometimes','required','integer','min:0','max:100'],
            'descripcion' => ['nullable','string'],
            'estado' => ['nullable','in:activo,inactivo'],
        ]);
        $policy->fill($data);
        $policy->save();
        return response()->json($policy);
    }

    public function destroy($id)
    {
        $policy = PoliticaCancelacion::findOrFail($id);
        $policy->delete();
        return response()->json(['message' => 'Política eliminada correctamente']);
    }
}
