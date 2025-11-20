<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Auth\AuthenticationException;

class Handler extends ExceptionHandler
{
    // Aquí van tus propiedades y métodos existentes...

    /**
     * Maneja el usuario no autenticado.
     */
  protected function unauthenticated($request, AuthenticationException $exception)
    {
        \Log::info('Entra a Handler::unauthenticated');
        dd('Entra a Handler::unauthenticated');

        return response()->json(['error' => 'No autenticado.'], 401);
    }
    protected function redirectTo($request)
    {
        // For APIs, don't redirect — just throw JSON response
        if (! $request->expectsJson()) {
            abort(response()->json([
                'message' => 'No autorizado.',
            ], 401));
        }
    }

    // Otros métodos...
}
