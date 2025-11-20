<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use App\Utils\AesUtil;
use phpseclib3\Crypt\AES;

class ResetPasswordController extends Controller
{
    public function reset(Request $request)
    {
        $request->validate([
            'data' => 'required|string',
            'iv' => 'required|string',
        ]);

        try {
            // 🔓 Usar el util
            $aesUtil = new AesUtil();
            $payload = $aesUtil->decryptPayload(
                $request->input('data'),
                $request->input('iv')
            );

            if (!$payload) {
                return response()->json(['error' => 'No se pudo descifrar la información.'], 400);
            }

            // ✅ Validar los datos descifrados
            $validated = validator($payload, [
                'email' => 'required|email',
                'token' => 'required|string',
                'password' => 'required|string|confirmed|min:6',
            ])->validate();

            $status = Password::reset(
                $validated,
                function ($user, $password) {
                    if (Hash::check($password, $user->password)) {
                        throw ValidationException::withMessages([
                            'password' => ['La nueva contraseña no puede ser igual a la actual.'],
                        ]);
                    }

                    $user->password = Hash::make($password);
                    $user->save();
                }
            );

            return $status === Password::PASSWORD_RESET
                ? response()->json(['message' => 'Contraseña restablecida correctamente.'])
                : response()->json(['error' => 'Token inválido o expirado.'], 400);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Error al procesar los datos.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }
}
