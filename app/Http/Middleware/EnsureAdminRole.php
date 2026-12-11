<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && (!auth()->user()->isAdmin() || (auth()->user()->expires_at && auth()->user()->expires_at->isPast()))) {
            abort(403, 'Accesso in sola lettura (Viewer) o scaduto.');
        }

        return $next($request);
    }
}
