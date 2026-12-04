<?php

namespace App\Utils;

use phpseclib3\Crypt\AES;
use RuntimeException;

class AesUtil
{
    private string $secretKey;

    public function __construct()
    {
        $key = config('security.aes_key');

        // Antes esto era env('APP_AES_KEY', '1234567890123456'). Tras
        // config:cache el env() devolvia null y entraba el literal por defecto,
        // degradando la clave en produccion sin ningun aviso.
        // Ahora se falla de forma explicita en vez de degradarse en silencio.
        if (empty($key)) {
            throw new RuntimeException(
                'APP_AES_KEY no esta configurada. Definala en el .env y ejecute '
                .'php artisan config:clear (o config:cache en produccion).'
            );
        }

        if (strlen($key) !== 16) {
            throw new RuntimeException(
                'APP_AES_KEY debe medir exactamente 16 bytes; mide '.strlen($key).'.'
            );
        }

        $this->secretKey = $key;
    }

    /**
     * Descifra un payload AES-CBC codificado en base64.
     */
    public function decryptPayload(string $data, string $iv): ?array
    {
        try {
            $aes = new AES('cbc');
            $aes->setKey($this->secretKey);
            $aes->setIV(base64_decode($iv));

            $decryptedJson = $aes->decrypt(base64_decode($data));

            if ($decryptedJson === false) {
                return null;
            }

            $payload = json_decode($decryptedJson, true);

            return is_array($payload) ? $payload : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
