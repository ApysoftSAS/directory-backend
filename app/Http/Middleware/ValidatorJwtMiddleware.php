<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Autentica al validador de sucursal contra el guard `validator`.
 *
 * Tres guards, tres mundos separados:
 *   api       → panel administrativo y negocios
 *   app       → consumidor
 *   validator → validador de sucursal
 *
 * El claim `guard: "validator"` impide que un token de otro guard sirva aquí.
 */
class ValidatorJwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['error' => 'Token no proporcionado.'], 401);
        }

        try {
            $payload = JWTAuth::setToken($token)->getPayload();

            if ($payload->get('guard') !== 'validator') {
                return response()->json(['error' => 'Este token no corresponde a un validador.'], 403);
            }

            $validator = Auth::guard('validator')->setToken($token)->user();

            if (! $validator) {
                return response()->json(['error' => 'Validador no encontrado.'], 404);
            }

            if (! $validator->active) {
                return response()->json(['error' => 'Cuenta de validador desactivada.'], 403);
            }

            Auth::guard('validator')->setUser($validator);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Token inválido o expirado.'], 401);
        }

        return $next($request);
    }
}
