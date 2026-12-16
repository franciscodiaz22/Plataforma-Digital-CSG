<?php

namespace App\Http\Middleware;

use App\Enums\Rol;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Uso en rutas: ->middleware('rol:GERENCIA,CAJERO'). Gerencia siempre pasa. */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario) {
            return redirect()->route('login');
        }

        if (! $usuario->activo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'Tu usuario está desactivado.']);
        }

        $permitidos = array_map(fn ($r) => Rol::from(strtoupper($r)), $roles);

        if ($usuario->rol !== Rol::GERENCIA && $permitidos && ! in_array($usuario->rol, $permitidos, true)) {
            abort(403, 'Tu rol no tiene acceso a esta sección.');
        }

        return $next($request);
    }
}
