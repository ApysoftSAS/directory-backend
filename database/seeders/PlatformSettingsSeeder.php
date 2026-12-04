<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catalogo de ajustes configurables desde el panel.
 *
 * Crea las filas con su tipo, etiqueta y banderas, pero SIN valor: las
 * credenciales las carga el SuperAdmin. Es idempotente y no pisa valores ya
 * definidos, asi que puede reejecutarse tras agregar ajustes nuevos.
 */
class PlatformSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [

            // ---------------------------------------------------------
            // SMS
            // ---------------------------------------------------------
            ['sms', 'enabled', 'boolean', false, false, 'Canal de SMS activo',
                'Mientras esté apagado, los códigos de verificación de celular no se envían.'],

            ['sms', 'driver', 'string', false, false, 'Proveedor',
                'log = solo registra en el log (sin costo). http = pasarela externa por HTTP.'],

            ['sms', 'endpoint', 'string', false, false, 'URL del proveedor',
                'Dirección a la que se envía la petición POST.'],

            ['sms', 'auth_type', 'string', false, false, 'Tipo de autenticación',
                'bearer, basic o header.'],

            ['sms', 'auth_header', 'string', false, false, 'Nombre de la cabecera',
                'Solo si el tipo de autenticación es header. Por ejemplo X-API-Key.'],

            ['sms', 'api_user', 'string', false, false, 'Usuario del proveedor',
                'Solo si la autenticación es basic.'],

            ['sms', 'api_key', 'string', true, true, 'Clave del proveedor',
                'Se guarda cifrada y no se puede consultar desde el panel.'],

            ['sms', 'sender_id', 'string', false, false, 'Remitente',
                'Nombre o número que verá el destinatario, si el proveedor lo admite.'],

            ['sms', 'field_to', 'string', false, false, 'Campo del destinatario',
                'Nombre del campo que espera el proveedor. Por defecto: to.'],

            ['sms', 'field_message', 'string', false, false, 'Campo del mensaje',
                'Nombre del campo que espera el proveedor. Por defecto: message.'],

            ['sms', 'field_sender', 'string', false, false, 'Campo del remitente',
                'Nombre del campo que espera el proveedor. Por defecto: from.'],

            ['sms', 'extra_payload', 'json', false, false, 'Campos adicionales',
                'JSON con campos fijos que exija el proveedor, como número de cuenta o plantilla.'],

            ['sms', 'default_country_code', 'string', false, false, 'Indicativo por defecto',
                'Se antepone cuando el celular viene en formato local. Colombia: 57.'],

            ['sms', 'timeout', 'integer', false, false, 'Tiempo de espera (segundos)',
                'Cuánto esperar la respuesta del proveedor antes de darla por fallida.'],

            // ---------------------------------------------------------
            // Notificaciones (los consume la Fase 4)
            // ---------------------------------------------------------
            ['notifications', 'max_per_user_per_day', 'integer', false, false,
                'Máximo de notificaciones promocionales por usuario al día',
                'Cuenta todos los negocios juntos. Protege contra la saturación.'],

            ['notifications', 'max_per_business_per_week', 'integer', false, false,
                'Máximo por usuario y negocio a la semana', null],

            ['notifications', 'quiet_hours_start', 'string', false, false,
                'Inicio del silencio nocturno', 'Formato 24 horas, por ejemplo 21:00.'],

            ['notifications', 'quiet_hours_end', 'string', false, false,
                'Fin del silencio nocturno', 'Formato 24 horas, por ejemplo 07:00.'],

            // ---------------------------------------------------------
            // Bonos
            // ---------------------------------------------------------
            ['coupons', 'default_claim_validity_hours', 'integer', false, false,
                'Vigencia por defecto del cupón reclamado (horas)',
                'Se usa cuando el negocio no define una vigencia propia.'],

            ['coupons', 'expiring_soon_hours', 'integer', false, false,
                'Aviso de "por vencer" (horas)',
                'Con cuánta antelación se considera que un cupón está por vencer.'],

            ['coupons', 'welcome_requires_verified_phone', 'boolean', false, false,
                'Exigir celular verificado para el bono de bienvenida',
                'Control antifraude: impide crear cuentas nuevas para reclamarlo otra vez.'],
        ];

        $defaults = [
            'sms.enabled'                             => '0',
            'sms.driver'                              => 'log',
            'sms.auth_type'                           => 'bearer',
            'sms.field_to'                            => 'to',
            'sms.field_message'                       => 'message',
            'sms.field_sender'                        => 'from',
            'sms.default_country_code'                => '57',
            'sms.timeout'                             => '10',
            'notifications.max_per_user_per_day'      => '3',
            'notifications.max_per_business_per_week' => '2',
            'notifications.quiet_hours_start'         => '21:00',
            'notifications.quiet_hours_end'           => '07:00',
            'coupons.default_claim_validity_hours'    => '720',
            'coupons.expiring_soon_hours'             => '24',
            'coupons.welcome_requires_verified_phone' => '1',
        ];

        $creados = 0;

        foreach ($catalog as [$group, $key, $type, $encrypted, $secret, $label, $description]) {
            $existing = PlatformSetting::where('group', $group)->where('key', $key)->first();

            if ($existing) {
                // Se refresca la metadata, nunca el valor ya configurado.
                $existing->forceFill([
                    'type'         => $type,
                    'is_encrypted' => $encrypted,
                    'is_secret'    => $secret,
                    'label'        => $label,
                    'description'  => $description,
                ])->save();

                continue;
            }

            PlatformSetting::create([
                'platform_setting_id' => (string) Str::uuid(),
                'group'        => $group,
                'key'          => $key,
                'value'        => $defaults["{$group}.{$key}"] ?? null,
                'type'         => $type,
                'is_encrypted' => $encrypted,
                'is_secret'    => $secret,
                'label'        => $label,
                'description'  => $description,
            ]);

            $creados++;
        }

        app(\App\Services\SettingsService::class)->flush();

        $this->command?->info("Catálogo de configuración listo. Ajustes nuevos: {$creados}.");
        $this->command?->line('El canal de SMS queda deshabilitado y en modo log hasta que se configure desde el panel.');
    }
}
