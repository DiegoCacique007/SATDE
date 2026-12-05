<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso en rutas: ->middleware('role:coordinador,admin')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->activo) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'Tu cuenta está inactiva.']);
        }

        if ($roles && ! $user->tieneRol(...$roles)) {
            abort(403, 'No tienes permiso para ver esta sección.');
        }

        return $next($request);
    }
}
