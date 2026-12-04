<?php

namespace App\Services\Sms;

interface SmsDriver
{
    /**
     * Envia un mensaje. Devuelve true si el proveedor lo acepto.
     *
     * @param  array<string, mixed>  $config
     */
    public function send(string $to, string $message, array $config): bool;

    /**
     * Claves de configuracion que este driver necesita para operar.
     *
     * @return array<int, string>
     */
    public function requiredKeys(): array;
}
