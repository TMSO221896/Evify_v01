<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UsuarioController extends Controller
{
    /**
     * Return paginated users with simple stats (total, anfitriones, proveedores and monthly trend)
     */
    public function index(Request $request)
    {
        $q = $request->query('q');
        $estado = $request->query('estado');
        $role = $request->query('role');

        // Base query for listing users
        $query = DB::table('users')
            ->leftJoin('role_user', 'users.id', '=', 'role_user.user_id')
            ->leftJoin('roles', 'role_user.role_id', '=', 'roles.id')
            ->select('users.id', 'users.name', 'users.email', 'users.estado', 'users.created_at', DB::raw("GROUP_CONCAT(DISTINCT roles.nombre) as roles"))
            ->groupBy('users.id');

        if ($q) {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('users.name', 'like', $like)
                    ->orWhere('users.email', 'like', $like);
            });
        }

        if ($estado) {
            $query->where('users.estado', $estado);
        }

        if ($role) {
            // filter users that have a role with nombre = $role
            $query->havingRaw('FIND_IN_SET(?, roles)', [$role]);
        }

        $perPage = max(10, (int) $request->query('per_page', 12));
        $users = $query->orderBy('users.created_at', 'desc')->paginate($perPage)->appends($request->query());

        // Stats
        $total = DB::table('users')->count();
        $activos = DB::table('users')->where('estado', 'activo')->count();
        $anfitriones = DB::table('role_user')
            ->join('roles', 'role_user.role_id', '=', 'roles.id')
            ->where('roles.nombre', 'anfitrion')
            ->count();
        $proveedores = DB::table('role_user')
            ->join('roles', 'role_user.role_id', '=', 'roles.id')
            ->where('roles.nombre', 'proveedor')
            ->count();

        // Monthly trend: compare current month created users vs previous month
        $now = now();
        $startCurrent = $now->copy()->startOfMonth();
        $startPrev = $startCurrent->copy()->subMonth();

        $countCurrent = DB::table('users')->whereBetween('created_at', [$startCurrent, $now])->count();
        $countPrev = DB::table('users')->whereBetween('created_at', [$startPrev, $startCurrent->copy()->subSecond()])->count();

        $trend = [
            'current' => $countCurrent,
            'previous' => $countPrev,
            'direction' => $countCurrent > $countPrev ? 'up' : ($countCurrent < $countPrev ? 'down' : 'flat'),
            'change' => $countPrev === 0 ? null : round((($countCurrent - $countPrev) / max(1, $countPrev)) * 100, 1)
        ];

        return response()->json([
            'data' => $users->items(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'prev_page_url' => $users->previousPageUrl(),
            'next_page_url' => $users->nextPageUrl(),
            'total' => $users->total(),
            'stats' => [
                'total' => (int)$total,
                'activos' => (int)$activos,
                'anfitriones' => (int)$anfitriones,
                'proveedores' => (int)$proveedores,
                'trend' => $trend,
            ],
        ]);
    }

    /**
     * Show user details
     */
    public function show($id)
    {
        $user = DB::table('users')
            ->leftJoin('role_user', 'users.id', '=', 'role_user.user_id')
            ->leftJoin('roles', 'role_user.role_id', '=', 'roles.id')
            ->select('users.*', DB::raw('GROUP_CONCAT(DISTINCT roles.nombre) as roles'))
            ->where('users.id', $id)
            ->groupBy('users.id')
            ->first();

        if (! $user) return response()->json(['message' => 'Not found'], 404);

        return response()->json($user);
    }

    /**
     * Update estado (suspend or activate) -- admin can suspend
     */
    public function updateEstado(Request $request, $id)
    {
        $data = $request->validate([
            'estado' => ['required', 'in:activo,suspendido']
        ]);

        $updated = DB::table('users')->where('id', $id)->update(['estado' => $data['estado'], 'updated_at' => now()]);

        if (! $updated) return response()->json(['message' => 'No se pudo actualizar o no existe el usuario'], 422);

        return response()->json(['message' => 'Estado actualizado']);
    }

    /**
     * Destroy user (optional) - proceed with caution
     */
    public function destroy($id)
    {
        try {
            $deleted = DB::table('users')->where('id', $id)->delete();
            if (! $deleted) return response()->json(['message' => 'Usuario no encontrado'], 404);
            return response()->json(['message' => 'Usuario eliminado']);
        } catch (\Exception $e) {
            Log::error('Failed to delete user: ' . $e->getMessage());
            return response()->json(['message' => 'Error eliminando usuario'], 500);
        }
    }
}
