<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Mail\ResetPasswordMail;
use App\Utils\AesUtil;

class ForgotPasswordController extends Controller
{
    public function forgot(Request $request)
    {

        $request->validate([
            'data' => 'required|string',
            'iv'   => 'required|string',
        ]);
        try {
            $aesUtil = new AesUtil();
            $payload = $aesUtil->decryptPayload($request->input('data'), $request->input('iv'));

            if (!isset($payload['email'])) {
                return response()->json(['error' => 'No se pudo descifrar la información.'], 400);
            }
            $validated = validator($payload, [
                'email' => 'required|email',
            ])->validate();

            $email = $validated['email'];

            $user = User::where('email', $email)->first();

            if (!$user) {
                return response()->json(['error' => 'No existe un usuario con ese correo.'], 404);
            }

            // Generar token propio
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => Hash::make($token),
                    'created_at' => Carbon::now(),
                ]
            );

            // Aquí NO llamamos Password::sendResetLink
            // Tú envías tu email manualmente
            $frontendUrl = env('FRONTEND_URL', 'http://localhost:5173');
            $resetUrl = "{$frontendUrl}/reset-password?token=$token&email={$user->email}";
            Mail::to($user->email)->send(new ResetPasswordMail($user, $resetUrl));
            return response()->json([
                'message' => 'Correo de recuperación enviado correctamente.',
            ]);
            /* return response()->json([
            'message' => 'Link enviado correctamente.',
            'debug_reset_url' => $resetUrl // quitar en producción
        ]);*/
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Error al procesar la solicitud.',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function validateResetToken(Request $request)
{
    $request->validate([
        'data' => 'required|string',
        'iv'   => 'required|string',
    ]);

    // 🔓 Desencriptar
    $aesUtil = new AesUtil();
    $payload = $aesUtil->decryptPayload($request->input('data'), $request->input('iv'));

    if (!$payload) {
        return response()->json(['error' => 'No se pudo descifrar la información.'], 400);
    }

    $validated = validator($payload, [
        'email' => 'required|email',
        'token' => 'required|string',
    ])->validate();

    $record = DB::table('password_reset_tokens')
        ->where('email',  $validated['email'])
        ->first();

    // ❗ FIX AQUÍ
    if (!$record || !Hash::check($validated['token'], $record->token)) {
        return response()->json(['message' => 'Token inválido o inexistente.'], 400);
    }

    // Verificar expiración
    if (Carbon::parse($record->created_at)->addHour()->isPast()) {
        return response()->json(['message' => 'El enlace ha expirado.'], 400);
    }

    return response()->json(['valid' => true]);
}

}
