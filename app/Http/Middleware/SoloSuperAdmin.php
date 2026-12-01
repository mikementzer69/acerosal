<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SoloSuperAdmin
{
    /**
     * Permite acceso únicamente al rol Superusuario (id_rol = 4).
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && (int)Auth::user()->id_rol === 4) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: esta sección es exclusiva para Superusuario.',
            ], 403);
        }

        return redirect()->route('dashboard')
            ->with('error', '🚫 Acceso denegado: Esta sección es exclusiva para Superusuario.');
    }
}
