<?php

namespace Database\Seeders;

use App\Models\Plans;
use Illuminate\Database\Seeder;

/**
 * Carga los limites numericos de cada plan.
 *
 * Los valores vienen del documento funcional. Se identifican por `code`, no
 * por nombre, para que renombrar un plan en la landing no rompa nada.
 *
 * Es idempotente: puede ejecutarse las veces que haga falta.
 */
class PlanLimitsSeeder extends Seeder
{
    public function run(): void
    {
        $limits = [
            'free' => [
                'max_branches'              => 1,
                'max_active_coupons'        => 5,
                'max_notified_users'        => 200,
                'max_validators_per_branch' => 1,
                'allows_email_channel'      => false,
                'allows_web_push'           => false,
                'allows_featured_profile'   => false,
                'allows_seo'                => false,
                'banners_per_week'          => 0,
                'promo_ads_per_month'       => 0,
            ],
            'pro' => [
                'max_branches'              => 3,
                'max_active_coupons'        => 100,
                'max_notified_users'        => 600,
                'max_validators_per_branch' => 3,
                'allows_email_channel'      => true,
                'allows_web_push'           => true,
                'allows_featured_profile'   => true,
                'allows_seo'                => true,
                'banners_per_week'          => 1,
                'promo_ads_per_month'       => 5,
            ],
            'pro_max' => [
                'max_branches'              => 6,
                'max_active_coupons'        => 500,
                'max_notified_users'        => 1000,
                'max_validators_per_branch' => 5,
                'allows_email_channel'      => true,
                'allows_web_push'           => true,
                'allows_featured_profile'   => true,
                'allows_seo'                => true,
                'banners_per_week'          => 2,
                // null = ilimitadas
                'promo_ads_per_month'       => null,
            ],
        ];

        foreach ($limits as $code => $values) {
            $affected = Plans::where('code', $code)->update($values);

            if ($affected === 0) {
                $this->command?->warn(
                    "No se encontró ningún plan con code '{$code}'. ".
                    'Revise que la migración de límites haya asignado los códigos.'
                );
            }
        }

        $sinCodigo = Plans::whereNull('code')->pluck('name');

        if ($sinCodigo->isNotEmpty()) {
            $this->command?->warn(
                'Planes sin código asignado: '.$sinCodigo->implode(', ').'. '.
                'El PlanLimitService les aplicará los límites más restrictivos hasta que se corrija.'
            );
        }

        $this->command?->info('Límites de plan cargados.');
    }
}
