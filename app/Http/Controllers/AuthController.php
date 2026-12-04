<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use App\Models\User;
use App\Utils\AesUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    // Número máximo de intentos fallidos permitidos
    protected $maxAttempts = 3;

    // Duración del bloqueo temporal (minutos)
    protected $lockMinutes = 15;

    public function login(Request $request):JsonResponse
    {
        $request->validate([
            'data' => 'required|string',
            'iv'   => 'required|string',
        ]);

        // 🔓 Desencriptar payload recibido
        $aesUtil = new AesUtil();
        $payload = $aesUtil->decryptPayload($request->input('data'), $request->input('iv'));

        if (!$payload) {
            return response()->json(['error' => 'No se pudo descifrar la información.'], 400);
        }

        // ✅ Validar datos desencriptados
        $validated = validator($payload, [
            'email'    => 'required|email',
            'password' => 'required|string',
        ])->validate();

        $email = $validated['email'];
        $password = $validated['password'];

        // Buscar usuario por email ANTES de intentar login
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json(['error' => 'Credenciales inválidas'], 401);
        }

        // 1. Verificar si está temporalmente bloqueado
        if ($user->locked_until && Carbon::now()->lessThan($user->locked_until)) {
            return response()->json([
                'error'             => 'Cuenta bloqueada temporalmente.',
                'locked_until'      => $user->locked_until->toDateTimeString(),
                'remaining_seconds' => Carbon::now()->diffInSeconds($user->locked_until),
            ], 423);
        }

        // 2. Verificar estado general
        if ($user->status === 'inactive') {
            return response()->json(['error' => 'Usuario inactivo. Contacte al administrador.'], 403);
        }

        if ($user->status === 'blocked') {
            return response()->json(['error' => 'Usuario bloqueado. Acceso denegado.'], 403);
        }

        // 3. Intentar login real
        if (!$token = auth('api')->attempt(['email' => $email, 'password' => $password])) {

            // Incrementa número de intentos fallidos
            $user->increment('failed_attempts');
            $user->refresh();

            // Si llegó al límite → bloquear usuario
            if ($user->failed_attempts >= $this->maxAttempts) {
                $user->status = 'blocked';
                $user->locked_until = Carbon::now()->addMinutes($this->lockMinutes);
                $user->failed_attempts = 0;
                $user->save();

                return response()->json([
                    'error'             => 'Cuenta bloqueada por intentos fallidos.',
                    'locked_until'      => $user->locked_until->toDateTimeString(),
                    'remaining_seconds' => Carbon::now()->diffInSeconds($user->locked_until),
                ], 423);
            }

            return response()->json([
                'error'              => 'Credenciales inválidas',
                'failed_attempts'    => $user->failed_attempts,
                'remaining_attempts' => $this->maxAttempts - $user->failed_attempts,
            ], 401);
        }

        // 4. Login exitoso → resetear contadores
        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->save();
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api')->factory()->getTTL() * 60,
        ]);
    }

    public function logout()
    {
        auth('api')->logout();
        return response()->json(['message' => 'Sesión cerrada correctamente']);
    }

    public function refresh()
    {
        try {
            $newToken = auth('api')->refresh();

            return response()->json([
                'access_token' => $newToken,
                'token_type'   => 'bearer',
                'expires_in'   => auth('api')->factory()->getTTL() * 60,
            ]);
        } catch (TokenExpiredException $e) {
            return response()->json(['error' => 'Token expirado'], 401);
        } catch (JWTException $e) {
            return response()->json(['error' => 'Token inválido'], 401);
        }
    }

    public function me()
    {
        $user = auth('api')->user();

        if (! $user) {
            return response()->json(['error' => 'No autenticado.'], 401);
        }

        $user->load('roles');

        return response()->json([
            'user_id' => $user->user_id,
            'name'    => $user->name,
            'email'   => $user->email,
            'status'  => $user->status,
            'roles'   => $user->roles->pluck('name')->values(),
            'scopes'  => $user->allModules()
                ->where('active', 1)
                ->map(fn ($m) => "module:{$m->name};{$m->url}")
                ->values(),
        ]);
    }
}
