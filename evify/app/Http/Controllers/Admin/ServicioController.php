<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use App\Notifications\ServiceStatusChangedNotification;
use App\Notifications\ServiceDeletedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ServicioController extends Controller
{
    /**
     * Return a paginated JSON list of servicios for admin panel.
     */
    public function index(Request $request)
    {
        $q = $request->query('q');
        $estado = $request->query('estado');

        $query = DB::table('servicios')
            ->leftJoin('categorias', 'servicios.fk_id_categoria', '=', 'categorias.id_categoria')
            ->leftJoin('users', 'servicios.fk_id_user', '=', 'users.id')
            ->select(
                'servicios.id_servicio',
                'servicios.nombre',
                'servicios.precio',
                'servicios.calificacion',
                'servicios.total_reservas',
                'servicios.estado',
                'servicios.created_at',
                'categorias.nombre as categoria_nombre',
                'users.name as proveedor_nombre',
                'users.email as proveedor_email'
            );

        if ($q) {
            $like = '%' . $q . '%';
            $query->where(function ($sub) use ($like) {
                $sub->where('servicios.nombre', 'like', $like)
                    ->orWhere('categorias.nombre', 'like', $like)
                    ->orWhere('users.name', 'like', $like);
            });
        }

        if ($estado) {
            $query->where('servicios.estado', $estado);
        }

        $perPage = max(10, (int) $request->query('per_page', 12));

        $items = $query->orderBy('servicios.created_at', 'desc')->paginate($perPage)->appends($request->query());

        return response()->json($items);
    }

    /**
     * Show a single servicio (readonly for admin inspection)
     */
    public function show($id)
    {
        $item = DB::table('servicios')
            ->leftJoin('categorias', 'servicios.fk_id_categoria', '=', 'categorias.id_categoria')
            ->leftJoin('users', 'servicios.fk_id_user', '=', 'users.id')
            ->select('servicios.*', 'categorias.nombre as categoria_nombre', 'users.name as proveedor_nombre', 'users.email as proveedor_email')
            ->where('servicios.id_servicio', $id)
            ->first();

        if (! $item) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json($item);
    }

    /**
     * Update only the estado field (admin can set to 'en_revision')
     */
    public function updateEstado(Request $request, $id)
    {
        $data = $request->validate([
            'estado' => ['required', 'in:en_revision']
        ]);

        // Use Eloquent to get the servicio and send notification
        $servicio = Servicio::with('proveedor')->where('id_servicio', $id)->first();

        if (! $servicio) {
            return response()->json(['message' => 'No se pudo actualizar o no existe el servicio'], 422);
        }

        $oldStatus = $servicio->estado;
        $servicio->estado = $data['estado'];
        $servicio->save();

        // Send notification to the service owner
        if ($servicio->proveedor) {
            $servicio->proveedor->notify(new ServiceStatusChangedNotification(
                $servicio->nombre,
                $oldStatus,
                $data['estado']
            ));
        }

        return response()->json(['message' => 'Estado actualizado']);
    }

    /**
     * Delete a servicio (admin permitted to remove)
     */
    public function destroy($id)
    {
        try {
            // Use Eloquent to get the servicio and send notification before deleting
            $servicio = Servicio::with('proveedor')->where('id_servicio', $id)->first();

            if (! $servicio) {
                return response()->json(['message' => 'Servicio no encontrado'], 404);
            }

            $servicioNombre = $servicio->nombre;
            $proveedor = $servicio->proveedor;

            $servicio->delete();

            // Send notification to the service owner
            if ($proveedor) {
                $proveedor->notify(new ServiceDeletedNotification(
                    $servicioNombre,
                    'El servicio ha sido eliminado por el administrador del sistema.'
                ));
            }

            return response()->json(['message' => 'Servicio eliminado']);
        } catch (\Exception $e) {
            Log::error('Failed to delete servicio: ' . $e->getMessage());
            return response()->json(['message' => 'Error al eliminar el servicio'], 500);
        }
    }
}
