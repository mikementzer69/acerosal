<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccesoCxc
{
    /**
     * Permite acceso al módulo de Cuentas por Cobrar únicamente al rol Contador,
     * Administrador (id_rol = 1) y Superusuario (id_rol = 4).
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check() && Auth::user()->puedeAccederCxc()) {
            return $next($request);
        }

        return redirect()
            ->route('dashboard')
            ->with('error', '🚫 Acceso denegado: Módulo asignado exclusivamente a Contador y Administración.');
    }
}
