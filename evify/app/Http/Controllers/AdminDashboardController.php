<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function __construct()
    {
        // Require authentication for dashboards; adjust middleware as needed
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $request->session()->put('active_role', 'administrador');
        // Determine period mode: 'days' (last N days), 'month' (specific month), 'year' (specific year)
        $mode = $request->query('mode', 'days');

        // Defaults
        $days = 30;
        $now = now();

        if ($mode === 'month') {
            $month = (int) $request->query('month', $now->month);
            $year = (int) $request->query('year', $now->year);
            $currentPeriodStart = \Illuminate\Support\Carbon::create($year, $month, 1)->startOfDay();
            $currentPeriodEnd = $currentPeriodStart->copy()->endOfMonth()->endOfDay();

            $previousPeriodStart = $currentPeriodStart->copy()->subMonth()->startOfMonth()->startOfDay();
            $previousPeriodEnd = $currentPeriodStart->copy()->subMonth()->endOfMonth()->endOfDay();

            $periodLabel = $currentPeriodStart->format('F Y'); // e.g., "October 2025"
            $periodMode = 'month';

        } elseif ($mode === 'year') {
            $year = (int) $request->query('year', $now->year);
            $currentPeriodStart = \Illuminate\Support\Carbon::createFromDate($year, 1, 1)->startOfDay();
            $currentPeriodEnd = $currentPeriodStart->copy()->endOfYear()->endOfDay();

            $previousPeriodStart = $currentPeriodStart->copy()->subYear()->startOfYear()->startOfDay();
            $previousPeriodEnd = $currentPeriodStart->copy()->subYear()->endOfYear()->endOfDay();

            $periodLabel = (string) $year;
            $periodMode = 'year';

        } else {
            // Default 'days' behavior: last $days days
            $currentPeriodEnd = $now;
            $currentPeriodStart = $now->copy()->subDays($days - 1)->startOfDay();

            $previousPeriodEnd = $currentPeriodStart->copy()->subDays(1)->endOfDay();
            $previousPeriodStart = $previousPeriodEnd->copy()->subDays($days - 1)->startOfDay();

            $periodLabel = $days;
            $periodMode = 'days';
        }

        // Helper closure to compute counts and deltas
        $computeMetrics = function ($queryCallback) use ($currentPeriodStart, $currentPeriodEnd, $previousPeriodStart, $previousPeriodEnd) {
            // total overall (no time filter)
            $totalAll = $queryCallback(null, null)->count();

            // current period
            $currentCount = $queryCallback($currentPeriodStart, $currentPeriodEnd)->count();

            // previous period
            $previousCount = $queryCallback($previousPeriodStart, $previousPeriodEnd)->count();

            // compute difference and percent change (handle previous==0)
            $diff = $currentCount - $previousCount;
            if ($previousCount === 0) {
                if ($currentCount === 0) {
                    $percent = 0;
                    $direction = 'neutral';
                } else {
                    $percent = 100;
                    $direction = 'up';
                }
            } else {
                $percent = round((($currentCount - $previousCount) / max(1, $previousCount)) * 100, 1);
                $direction = $percent > 0 ? 'up' : ($percent < 0 ? 'down' : 'neutral');
            }

            return [
                'totalAll' => $totalAll,
                'current' => $currentCount,
                'previous' => $previousCount,
                'diff' => $diff,
                'percent' => $percent,
                'direction' => $direction,
            ];
        };

        // Total users (all users not filtered by role)
        $usersMetrics = $computeMetrics(function ($start, $end) {
            $q = User::query();
            if ($start && $end) $q->whereBetween('created_at', [$start, $end]);
            return $q;
        });

        // Anfitriones
        $anfitrionesMetrics = $computeMetrics(function ($start, $end) {
            $q = User::whereHas('roles', function ($r) {
                $r->whereRaw('LOWER(nombre) = ?', ['anfitrion']);
            });
            if ($start && $end) $q->whereBetween('created_at', [$start, $end]);
            return $q;
        });

        // Proveedores
        $proveedoresMetrics = $computeMetrics(function ($start, $end) {
            $q = User::whereHas('roles', function ($r) {
                $r->whereRaw('LOWER(nombre) = ?', ['proveedor']);
            });
            if ($start && $end) $q->whereBetween('created_at', [$start, $end]);
            return $q;
        });

        return view('dashboards.admin', array_merge(
            compact('usersMetrics', 'anfitrionesMetrics', 'proveedoresMetrics'),
            ['periodMode' => $periodMode, 'periodLabel' => $periodLabel, 'periodDays' => $days]
        ));
    }
}
