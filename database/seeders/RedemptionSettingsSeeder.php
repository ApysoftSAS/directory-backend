<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Agrega el ajuste de la ventana de reversión de canje al catálogo de
 * platform_settings. Es idempotente.
 */
class RedemptionSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'group'       => 'coupons',
                'key'         => 'reversal_window_hours',
                'value'       => '24',
                'type'        => 'integer',
                'label'       => 'Ventana de reversión de canje (horas)',
                'description' => 'Tiempo que tiene el dueño del negocio para revertir un canje ejecutado por error.',
            ],
        ];

        foreach ($items as $item) {
            PlatformSetting::firstOrCreate(
                ['group' => $item['group'], 'key' => $item['key']],
                array_merge($item, [
                    'platform_setting_id' => (string) Str::uuid(),
                    'is_encrypted' => false,
                    'is_secret'    => false,
                ])
            );
        }

        app(\App\Services\SettingsService::class)->forget('coupons');

        $this->command?->info('Ajustes de canje cargados.');
    }
}
