<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Cambiar contraseña del usuario AUTENTICADO
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password'      => 'required|string',
            'new_password'          => 'required|string|min:8|confirmed',
            // “new_password_confirmation” debe venir del form
        ]);

        $user = auth('api')->user();

        // Validar contraseña actual
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'error' => 'La contraseña actual es incorrecta.'
            ], 400);
        }

        // Evitar que ponga la misma contraseña que antes
        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'error' => 'La nueva contraseña no puede ser igual a la actual.'
            ], 400);
        }

        // Actualizar contraseña
        $user->password = Hash::make($request->new_password);

        // Opcional: Resetear intentos fallidos y desbloquear
        $user->failed_attempts = 0;
        $user->locked_until = null;

        $user->save();

        // Invalida todos los tokens activos (muy recomendable)
        auth('api')->invalidate(true);

        return response()->json([
            'message' => 'Contraseña actualizada correctamente. Por favor, inicie sesión nuevamente.'
        ]);
    }
}
