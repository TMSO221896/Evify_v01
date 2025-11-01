<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Servicio;
use App\Models\Categoria;
use Illuminate\Support\Facades\Auth;

class ProveedorDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $request->session()->put('active_role', 'proveedor');

        // Get servicios for the authenticated user
        $servicios = Servicio::where('fk_id_user', Auth::id())
            ->with(['categoria', 'imagenes'])
            ->latest()
            ->get();

        // Get all categories for the wizard
        $categorias = Categoria::orderBy('nombre')->get();

        return view('dashboards.proveedor', compact('servicios', 'categorias'));
    }

    /**
     * Return provider's reservas (solicitud_servicio rows) as JSON for dashboard rendering
     */
    public function reservasJson(Request $request)
    {
        $userId = auth()->id();
        if (!$userId) return response()->json(['error' => 'Unauthorized'], 401);

        try {
            $rows = \Illuminate\Support\Facades\DB::table('solicitud_servicio')
                ->join('servicios', 'solicitud_servicio.fk_id_servicio', '=', 'servicios.id_servicio')
                ->leftJoin('perfiles_proveedor', 'servicios.fk_id_perfil_proveedor', '=', 'perfiles_proveedor.id')
                ->leftJoin('evento', 'solicitud_servicio.fk_id_evento', '=', 'evento.id_evento')
                ->where(function($q) use ($userId) {
                    $q->where('servicios.fk_id_user', $userId)
                      ->orWhere('perfiles_proveedor.user_id', $userId);
                })
                ->select(
                    'solicitud_servicio.id_solicitud',
                    'solicitud_servicio.fk_id_evento',
                    'solicitud_servicio.fk_id_servicio',
                    'solicitud_servicio.cantidad',
                    'solicitud_servicio.subtotal',
                    'solicitud_servicio.tipo_cotizacion',
                    'solicitud_servicio.estado',
                    'solicitud_servicio.created_at as solicitud_created_at',
                    'servicios.nombre as servicio_nombre',
                    'servicios.id_servicio as servicio_id',
                    'evento.nombre_evento as evento_nombre',
                    'evento.fecha_evento',
                    'evento.hora_evento',
                    'evento.direccion as evento_direccion',
                    'evento.latitud_evento as evento_latitud',
                    'evento.longitud_evento as evento_longitud'
                )
                ->orderBy('solicitud_servicio.created_at', 'desc')
                ->get();

            // compute simple stats
            $totalPending = $rows->where('estado', 'cotizando')->count();
            $totalConfirmed = $rows->where('estado', 'aceptada')->count();

            return response()->json(['reservas' => $rows, 'stats' => ['pending' => $totalPending, 'confirmed' => $totalConfirmed]]);
        } catch (\Exception $e) {
            \Log::error('Failed to load provider reservas: ' . $e->getMessage());
            return response()->json(['error' => 'No se pudieron obtener las reservas'], 500);
        }
    }
}
