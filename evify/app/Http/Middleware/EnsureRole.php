<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureRole
{
    /**
     * Handle an incoming request.
     * Usage in routes: ->middleware('role:admin') or ->middleware('role:anfitrion|proveedor')
     */
    public function handle(Request $request, Closure $next, $roles)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // normalize roles param to array
        $allowed = preg_split('/[|,]/', $roles);
        $allowed = array_map('strtolower', array_map('trim', $allowed));

        // get user roles names
        $userRoles = $user->roles()->pluck('nombre')->map(fn($v) => strtolower($v))->toArray();

        // check intersection
        foreach ($allowed as $r) {
            if (in_array($r, $userRoles, true)) {
                return $next($request);
            }
        }

        // forbidden
        abort(403, 'No tienes permiso para ver esta página.');
    }
}
