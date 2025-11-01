<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserNotSuspended
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->estado === 'suspendido') {
            auth()->logout();
            
            return redirect('/')
                ->with('error', 'Tu cuenta ha sido suspendida. No puedes acceder a esta área.');
        }

        return $next($request);
    }
}
