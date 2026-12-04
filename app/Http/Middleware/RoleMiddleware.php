<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autoriza el acceso segun los roles del usuario autenticado.
 *
 * Uso en rutas:
 *   Route::middleware(['jwt.verify', 'role:Admin'])->group(...)
 *   Route::middleware(['jwt.verify', 'role:Admin,Register_Business'])->group(...)
 *
 * Se ejecuta SIEMPRE despues de jwt.verify, que es quien resuelve el usuario.
 * Los roles se leen de la base de datos, no del token: si a un usuario se le
 * revoca un rol, el cambio aplica de inmediato y no cuando expire su JWT.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::guard('api')->user();

        if (! $user) {
            return response()->json([
                'error' => 'No autenticado.',
            ], 401);
        }

        if (empty($roles)) {
            return $next($request);
        }

        if (! $user->hasAnyRole($roles)) {
            return response()->json([
                'error' => 'No tiene permisos para acceder a este recurso.',
            ], 403);
        }

        return $next($request);
    }
}
