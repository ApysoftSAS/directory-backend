<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/**
 * Driver por defecto: no envia nada, deja el mensaje en el log.
 *
 * Es el driver activo mientras no se contrate un proveedor. Permite probar
 * todo el flujo de verificacion de celular en local y en staging sin costo y
 * sin credenciales.
 */
class LogSmsDriver implements SmsDriver
{
    public function send(string $to, string $message, array $config): bool
    {
        Log::info('[SMS simulado]', [
            'to'      => $to,
            'message' => $message,
        ]);

        return true;
    }

    public function requiredKeys(): array
    {
        return [];
    }
}
