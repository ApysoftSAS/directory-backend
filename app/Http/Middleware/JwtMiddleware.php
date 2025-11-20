<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Auth;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Obtener token desde los headers
        $token = $request->bearerToken() ?: $request->header('X-Authorization');

        if (!$token) {
            return response()->json(['error' => 'Token no proporcionado.'], 401);
        }

        try {
            // Autenticar token
            $user = JWTAuth::setToken($token)->authenticate();

            if (!$user) {
                return response()->json(['error' => 'Usuario no encontrado.'], 404);
            }

            // ✅ REGISTRAR usuario en el guard api
            Auth::guard('api')->setUser($user);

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
