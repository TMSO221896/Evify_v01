<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\UserSuspendedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'role:administrador']);
    }

    /**
     * List users with pagination, search, and filters.
     */
    public function index(Request $request)
    {
        $query = User::query()->with('roles');

        // Search by name or email
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($role = $request->query('role')) {
            $query->whereHas('roles', function ($q) use ($role) {
                $q->whereRaw('LOWER(nombre) = ?', [strtolower($role)]);
            });
        }

        // Filter by estado (activo/suspendido)
        if ($estado = $request->query('estado')) {
            $query->where('estado', $estado);
        }

        // Order by most recent
        $query->orderBy('created_at', 'desc');

        $users = $query->paginate(15);

        return response()->json($users);
    }

    /**
     * Show detailed user information.
     */
    public function show($id)
    {
        $user = User::with('roles', 'perfilProveedor')->findOrFail($id);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'telefono' => $user->telefono,
            'edad' => $user->edad,
            'sexo' => $user->sexo,
            'biografia' => $user->biografia,
            'latitud' => $user->latitud,
            'longitud' => $user->longitud,
            'direccion' => $user->direccion,
            'redes_sociales' => $user->redes_sociales,
            'foto_perfil' => $user->foto_perfil,
            'estado' => $user->estado,
            'email_verified_at' => $user->email_verified_at,
            'two_factor_enabled' => $user->two_factor_enabled,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
            'roles' => $user->roles->pluck('nombre'),
            'perfil_proveedor' => $user->perfilProveedor ? [
                'empresa' => $user->perfilProveedor->empresa,
                'anios_experiencia' => $user->perfilProveedor->anios_experiencia,
                'contacto_telefono' => $user->perfilProveedor->contacto_telefono,
                'descripcion' => $user->perfilProveedor->descripcion,
                'estado_verificacion' => $user->perfilProveedor->estado_verificacion,
                'foto_empresa' => $user->perfilProveedor->foto_empresa,
                'sitio_web' => $user->perfilProveedor->sitio_web,
            ] : null,
        ]);
    }

    /**
     * Suspend or activate a user.
     */
    public function suspend(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'estado' => 'required|in:activo,suspendido',
        ]);

        $user->estado = $request->input('estado');
        $user->save();

        // Send email notification
        $action = $request->input('estado') === 'suspendido' ? 'suspended' : 'activated';
        $user->notify(new UserSuspendedNotification($action));

        return response()->json([
            'message' => 'Estado actualizado correctamente.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'estado' => $user->estado,
            ],
        ]);
    }

    /**
     * Delete a user.
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting the currently authenticated admin
        if (auth()->id() === $user->id) {
            return response()->json([
                'message' => 'No puedes eliminar tu propia cuenta.',
            ], 403);
        }

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }
}
