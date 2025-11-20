<?php

namespace App\Traits;

trait ApiResponse
{
    // 📌 Respuesta exitosa genérica
    protected function success($message = 'OK', $data = null, $status = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data
        ], $status);
    }

    // 📌 Error genérico
    protected function error($message = 'Error', $status = 400, $errors = null)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
            'errors'  => $errors
        ], $status);
    }


    // ------------------------------
    // 📌 RESPUESTAS ESTANDARIZADAS
    // ------------------------------

    protected function created($message = 'Creado correctamente.', $data = null)
    {
        return $this->success($message, $data, 201);
    }

    protected function badRequest($message = 'Solicitud inválida.', $errors = null)
    {
        return $this->error($message, 400, $errors);
    }

    protected function unauthorized($message = 'No autorizado.')
    {
        return $this->error($message, 401);
    }

    protected function forbidden($message = 'Acceso denegado.')
    {
        return $this->error($message, 403);
    }

    protected function notFound($message = 'Recurso no encontrado.')
    {
        return $this->error($message, 404);
    }

    protected function conflict($message = 'Conflicto con los datos existentes.')
    {
        return $this->error($message, 409);
    }

    protected function validationError($errors, $message = 'Errores de validación.')
    {
        return $this->error($message, 422, $errors);
    }

    protected function serverError($message = 'Error interno del servidor.')
    {
        return $this->error($message, 500);
    }
}
