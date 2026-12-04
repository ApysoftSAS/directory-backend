<?php

namespace App\Services\Sms;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Log;

/**
 * Punto unico de envio de SMS.
 *
 * Toda la configuracion vive en `platform_settings`, grupo `sms`, y la
 * administra el SuperAdmin desde el panel. Cambiar de proveedor o rotar una
 * credencial no requiere tocar el .env ni redesplegar.
 */
class SmsGateway
{
    public const GROUP = 'sms';

    public function __construct(
        private readonly SettingsService $settings
    ) {}

    public function send(string $to, string $message): bool
    {
        if (! $this->isEnabled()) {
            Log::info('Envío de SMS omitido: el canal está deshabilitado.');

            return false;
        }

        $config = $this->settings->all(self::GROUP);
        $driver = $this->resolveDriver((string) ($config['driver'] ?? 'log'));

        $missing = array_filter(
            $driver->requiredKeys(),
            fn (string $key) => empty($config[$key])
        );

        if (! empty($missing)) {
            Log::error('Configuración de SMS incompleta.', ['faltantes' => array_values($missing)]);

            return false;
        }

        return $driver->send($this->normalizePhone($to, $config), $message, $config);
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get(self::GROUP, 'enabled', false);
    }

    /**
     * Drivers disponibles. Agregar uno nuevo es agregar una entrada aqui.
     */
    private function resolveDriver(string $name): SmsDriver
    {
        return match ($name) {
            'http'  => new HttpSmsDriver(),
            default => new LogSmsDriver(),
        };
    }

    /**
     * Antepone el indicativo de pais cuando el numero viene en formato local.
     *
     * Los usuarios escriben su celular como lo usan a diario. Casi todas las
     * pasarelas exigen formato internacional, y enviar sin indicativo es una
     * fuente silenciosa de mensajes no entregados que igual se cobran.
     */
    private function normalizePhone(string $phone, array $config): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return $phone;
        }

        $countryCode = ltrim((string) ($config['default_country_code'] ?? '57'), '+');

        if (str_starts_with($digits, $countryCode) && strlen($digits) > 10) {
            return '+'.$digits;
        }

        return '+'.$countryCode.$digits;
    }

    /**
     * Envio de prueba para el panel del SuperAdmin.
     *
     * @return array{ok: bool, message: string}
     */
    public function test(string $to): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'message' => 'El canal de SMS está deshabilitado.'];
        }

        $ok = $this->send($to, 'Ubiky: mensaje de prueba de configuración.');

        return [
            'ok'      => $ok,
            'message' => $ok
                ? 'Mensaje enviado. Verifique la recepción en el número indicado.'
                : 'El proveedor no aceptó el envío. Revise el log de la aplicación.',
        ];
    }
}
