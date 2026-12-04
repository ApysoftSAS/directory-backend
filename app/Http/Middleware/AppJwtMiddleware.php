<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Autentica al usuario final contra el guard `app`.
 *
 * Punto critico: verifica el claim `guard` del token. Sin esa comprobacion,
 * un token emitido para un consumidor podria usarse en los endpoints
 * administrativos y al reves, porque ambos guards firman con el mismo
 * JWT_SECRET. El claim es lo que mantiene separados los dos mundos.
 */
class AppJwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->header('X-Authorization');

        if (! $token) {
            return response()->json(['error' => 'Token no proporcionado.'], 401);
        }

        try {
            $payload = JWTAuth::setToken($token)->getPayload();

            if ($payload->get('guard') !== 'app') {
                return response()->json([
                    'error' => 'Este token no corresponde a una cuenta de usuario.',
                ], 403);
            }

            $user = Auth::guard('app')->setToken($token)->user();

            if (! $user) {
                return response()->json(['error' => 'Usuario no encontrado.'], 404);
            }

            if ($user->status === 'blocked') {
                return response()->json(['error' => 'Cuenta bloqueada.'], 403);
            }

            if ($user->status === 'inactive') {
                return response()->json(['error' => 'Cuenta inactiva.'], 403);
            }

            Auth::guard('app')->setUser($user);
        } catch (TokenExpiredException $e) {
            return response()->json(['error' => 'Token expirado.'], 401);
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Token inválido.'], 401);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Error procesando token.'], 401);
        }

        return $next($request);
    }
}
