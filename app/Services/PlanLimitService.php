<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Plans;

/**
 * Unica fuente de verdad sobre que puede hacer un negocio segun su plan.
 *
 * Todo el codigo que necesite saber si un negocio puede crear una sucursal,
 * publicar un bono o usar un canal de notificacion debe pasar por aqui. Si la
 * regla se replica en un controlador, tarde o temprano las dos copias se
 * desincronizan y el limite deja de aplicarse en algun camino.
 */
class PlanLimitService
{
    /**
     * Limites del plan gratuito. Se usan tambien como respaldo cuando un
     * negocio no tiene suscripcion activa, o cuando su plan quedo sin `code`
     * asignado: ante la duda, los limites mas restrictivos.
     *
     * @var array<string, int|bool|null>
     */
    private const FALLBACK = [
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
    ];

    /**
     * Plan vigente del negocio, o null si no tiene suscripcion activa.
     */
    public function planFor(Business $business): ?Plans
    {
        return $business->activeSubscription?->plan;
    }

    /**
     * Valor de un limite para el negocio dado.
     */
    public function limit(Business $business, string $key): int|bool|null
    {
        $plan = $this->planFor($business);

        if (! $plan || $plan->code === null) {
            return self::FALLBACK[$key] ?? null;
        }

        // promo_ads_per_month admite null como "ilimitado", asi que no se
        // puede usar ?? para caer al respaldo: null es un valor legitimo.
        if (! array_key_exists($key, $plan->getAttributes())) {
            return self::FALLBACK[$key] ?? null;
        }

        return $plan->{$key};
    }

    // -----------------------------------------------------------------
    // Consultas de capacidad
    // -----------------------------------------------------------------

    public function maxBranches(Business $business): int
    {
        return (int) $this->limit($business, 'max_branches');
    }

    public function usedBranches(Business $business): int
    {
        return $business->branches()->count();
    }

    public function canCreateBranch(Business $business): bool
    {
        return $this->usedBranches($business) < $this->maxBranches($business);
    }

    public function remainingBranches(Business $business): int
    {
        return max(0, $this->maxBranches($business) - $this->usedBranches($business));
    }

    /**
     * Canales de notificacion habilitados por el plan.
     *
     * El push en la aplicacion esta disponible en todos los planes; es el
     * canal base del producto. Correo y push web dependen del plan.
     *
     * @return array<int, string>
     */
    public function availableChannels(Business $business): array
    {
        $channels = ['app_push'];

        if ($this->limit($business, 'allows_email_channel')) {
            $channels[] = 'email';
        }

        if ($this->limit($business, 'allows_web_push')) {
            $channels[] = 'web_push';
        }

        return $channels;
    }

    public function allowsChannel(Business $business, string $channel): bool
    {
        return in_array($channel, $this->availableChannels($business), true);
    }

    public function maxNotifiedUsers(Business $business): int
    {
        return (int) $this->limit($business, 'max_notified_users');
    }

    /**
     * Cupo de bonos activos. La Fase 2 lo consulta al publicar un bono.
     */
    public function maxActiveCoupons(Business $business): int
    {
        return (int) $this->limit($business, 'max_active_coupons');
    }

    public function maxValidatorsPerBranch(Business $business): int
    {
        return (int) $this->limit($business, 'max_validators_per_branch');
    }

    public function hasFeaturedProfile(Business $business): bool
    {
        return (bool) $this->limit($business, 'allows_featured_profile');
    }

    public function hasSeo(Business $business): bool
    {
        return (bool) $this->limit($business, 'allows_seo');
    }

    /**
     * Resumen para el dashboard del negocio: que tiene, que usa y que le queda.
     *
     * @return array<string, mixed>
     */
    public function summary(Business $business): array
    {
        $plan = $this->planFor($business);

        return [
            'plan' => $plan ? [
                'code'  => $plan->code,
                'name'  => $plan->name,
                'price' => $plan->price,
            ] : null,
            'has_active_subscription' => $plan !== null,
            'branches' => [
                'used'      => $this->usedBranches($business),
                'max'       => $this->maxBranches($business),
                'remaining' => $this->remainingBranches($business),
            ],
            'coupons' => [
                'max_active' => $this->maxActiveCoupons($business),
            ],
            'notifications' => [
                'max_users' => $this->maxNotifiedUsers($business),
                'channels'  => $this->availableChannels($business),
            ],
            'features' => [
                'featured_profile' => $this->hasFeaturedProfile($business),
                'seo'              => $this->hasSeo($business),
                'banners_per_week' => (int) $this->limit($business, 'banners_per_week'),
                'promo_ads'        => $this->limit($business, 'promo_ads_per_month'),
            ],
        ];
    }
}
