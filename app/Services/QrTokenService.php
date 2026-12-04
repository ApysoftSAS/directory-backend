<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;

/**
 * Tokens de canje con firma HMAC y rotacion temporal.
 *
 * El QR dinamico que ve el usuario contiene un token que:
 *   - Identifica el cupon (claim_id)
 *   - Caduca cada 30 segundos (ventana)
 *   - Esta firmado con HMAC-SHA256 usando APP_KEY como secreto
 *
 * Al escanear, el validador envia el token y el backend lo revalida. Una
 * captura de pantalla compartida deja de servir a los 30 segundos.
 *
 * El codigo de texto (claim.code) sigue existiendo como respaldo: si la caja
 * no tiene lector de QR o no tiene conexion, el usuario dicta el codigo y el
 * validador lo teclea. Ese camino no tiene rotacion, pero si tiene validacion
 * contra el servidor.
 */
class QrTokenService
{
    private const WINDOW_SECONDS = 30;

    /**
     * Genera el token para la ventana actual.
     *
     * @return array{token: string, expires_in: int}
     */
    public function generate(string $claimId): array
    {
        $window = $this->currentWindow();
        $token = $this->sign($claimId, $window);

        // Cuantos segundos faltan para que este token expire.
        $elapsed = time() - ($window * self::WINDOW_SECONDS);
        $remaining = max(1, self::WINDOW_SECONDS - $elapsed);

        return [
            'token'      => $token,
            'expires_in' => $remaining,
        ];
    }

    /**
     * Valida un token. Acepta la ventana actual y la inmediatamente anterior
     * para absorber el desfase de reloj entre el telefono del usuario y el
     * servidor.
     */
    public function verify(string $claimId, string $token): bool
    {
        $window = $this->currentWindow();

        // Ventana actual
        if (hash_equals($this->sign($claimId, $window), $token)) {
            return true;
        }

        // Ventana anterior (tolerancia de un periodo)
        if (hash_equals($this->sign($claimId, $window - 1), $token)) {
            return true;
        }

        return false;
    }

    private function currentWindow(): int
    {
        return intdiv(time(), self::WINDOW_SECONDS);
    }

    private function sign(string $claimId, int $window): string
    {
        $payload = $claimId.'|'.$window;
        $secret  = Config::get('app.key');

        return hash_hmac('sha256', $payload, $secret);
    }

    /**
     * Contenido que se codifica en el QR.
     *
     * El frontend lo convierte en un codigo QR visible. Contiene el claim_id
     * y el token firmado, separados por punto.
     */
    public function qrPayload(string $claimId): string
    {
        $data = $this->generate($claimId);

        return $claimId.'.'.$data['token'];
    }

    /**
     * Parsea el payload del QR y valida la firma.
     *
     * @return string|null  El claim_id si la firma es valida, null si no.
     */
    public function parseAndVerify(string $payload): ?string
    {
        $parts = explode('.', $payload, 2);

        if (count($parts) !== 2) {
            return null;
        }

        [$claimId, $token] = $parts;

        return $this->verify($claimId, $token) ? $claimId : null;
    }
}
