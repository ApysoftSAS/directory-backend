<?php

namespace App\Utils;

use phpseclib3\Crypt\AES;

class AesUtil
{
    private $secretKey;

    public function __construct()
    {
        $this->secretKey = env('APP_AES_KEY', '1234567890123456'); // 16 bytes exactos
    }

    /**
     * Desencripta un payload AES CBC con base64
     */
    public function decryptPayload(string $data, string $iv): ?array
    {
        try {
            $aes = new AES('cbc');
            $aes->setKey($this->secretKey);
            $aes->setIV(base64_decode($iv));

            $decryptedJson = $aes->decrypt(base64_decode($data));
            $payload = json_decode($decryptedJson, true);

            return $payload ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
