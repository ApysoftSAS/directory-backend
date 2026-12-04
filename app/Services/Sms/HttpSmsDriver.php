<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Driver generico sobre HTTP.
 *
 * No amarra el proyecto a un proveedor concreto: el SuperAdmin configura la
 * URL, el metodo de autenticacion y los nombres de los campos desde el panel.
 * Sirve para la mayoria de pasarelas de SMS del mercado, que exponen un POST
 * con destinatario y texto.
 *
 * Si el proveedor definitivo no encaja en este molde, se agrega un driver
 * propio implementando SmsDriver y se registra en SmsGateway::resolveDriver().
 * No hay que tocar nada mas del sistema.
 */
class HttpSmsDriver implements SmsDriver
{
    public function send(string $to, string $message, array $config): bool
    {
        $url = $config['endpoint'] ?? null;

        if (empty($url)) {
            Log::warning('SMS no enviado: falta el endpoint del proveedor.');

            return false;
        }

        $payload = [
            ($config['field_to'] ?? 'to')           => $to,
            ($config['field_message'] ?? 'message') => $message,
        ];

        if (! empty($config['sender_id'])) {
            $payload[$config['field_sender'] ?? 'from'] = $config['sender_id'];
        }

        // Campos fijos adicionales que exija el proveedor: numero de cuenta,
        // identificador de plantilla, etc.
        if (! empty($config['extra_payload']) && is_array($config['extra_payload'])) {
            $payload = array_merge($payload, $config['extra_payload']);
        }

        try {
            $request = Http::timeout((int) ($config['timeout'] ?? 10))->acceptJson();

            $request = match ($config['auth_type'] ?? 'bearer') {
                'bearer' => $request->withToken((string) ($config['api_key'] ?? '')),
                'basic'  => $request->withBasicAuth(
                    (string) ($config['api_user'] ?? ''),
                    (string) ($config['api_key'] ?? '')
                ),
                'header' => $request->withHeaders([
                    ($config['auth_header'] ?? 'X-API-Key') => (string) ($config['api_key'] ?? ''),
                ]),
                default  => $request,
            };

            $response = $request->post($url, $payload);

            if ($response->successful()) {
                return true;
            }

            // Se registra el estado y un fragmento del cuerpo, nunca las
            // credenciales ni el payload completo.
            Log::error('El proveedor de SMS rechazó el envío.', [
                'status' => $response->status(),
                'body'   => mb_substr($response->body(), 0, 500),
            ]);

            return false;
        } catch (\Throwable $e) {
            Log::error('Error enviando SMS: '.$e->getMessage());

            return false;
        }
    }

    public function requiredKeys(): array
    {
        return ['endpoint', 'api_key'];
    }
}
