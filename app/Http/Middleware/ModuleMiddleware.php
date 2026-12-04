<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autoriza el acceso segun los modulos activos asignados a los roles del usuario.
 *
 * Aprovecha las tablas modules y modules_roles que ya existen y se siembran,
 * y permite permisos mas finos que el rol cuando hagan falta.
 *
 * Uso en rutas:
 *   Route::middleware(['jwt.verify', 'module:Categorias'])->group(...)
 *
 * Nota: el rol Admin no se salta esta verificacion de forma implicita. Si Admin
 * debe tener acceso total, asignele todos los modulos en el seeder. Un bypass
 * silencioso por rol vuelve inauditable el sistema de permisos.
 */
class ModuleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$modules): Response
    {
        $user = Auth::guard('api')->user();

        if (! $user) {
            return response()->json([
                'error' => 'No autenticado.',
            ], 401);
        }

        if (empty($modules)) {
            return $next($request);
        }

        if (! $user->hasAnyModule($modules)) {
            return response()->json([
                'error' => 'No tiene acceso a este modulo.',
            ], 403);
        }

        return $next($request);
    }
}
