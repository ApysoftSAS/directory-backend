<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Error de regla de negocio del motor de bonos.
 *
 * Lleva su propio codigo HTTP para que el controlador no tenga que traducir
 * cada caso: 422 por defecto, 402 cuando el bloqueo es por cupo del plan (y
 * la interfaz debe invitar a mejorar el plan), 403 cuando falta un requisito
 * del usuario.
 */
class CouponException extends Exception
{
    public function __construct(
        string $message,
        private readonly int $status = 422
    ) {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function render(): JsonResponse
    {
        return response()->json(['error' => $this->getMessage()], $this->status);
    }
}
