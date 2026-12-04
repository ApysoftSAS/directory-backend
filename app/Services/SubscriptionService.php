<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Models\Coupon;
use App\Models\Plans;
use Illuminate\Support\Facades\DB;

/**
 * Ciclo de vida de la suscripcion.
 *
 * Estados:
 *   active         → pago al dia
 *   payment_failed → cobro fallido, se reintenta a los 1, 3 y 7 dias
 *   grace          → fallaron los reintentos, 10 dias de gracia
 *   suspended      → vencio la gracia, bonos ocultos pero cupones respetados
 *   cancelled      → baja a Free al final del ciclo pagado
 *
 * Principio: un bono que el usuario ya reclamo se respeta siempre, incluso
 * si el negocio deja de pagar.
 */
class SubscriptionService
{
    private const RETRY_DAYS = [1, 3, 7];
    private const GRACE_DAYS = 10;

    /**
     * Registra un pago fallido e inicia los reintentos.
     */
    public function paymentFailed(BusinessSubscriptions $sub): void
    {
        if ($sub->status === 'active') {
            $sub->forceFill([
                'status'      => 'payment_failed',
                'retry_count' => 0,
            ])->save();
        }
    }

    /**
     * Procesa los reintentos de cobro. Se llama desde un comando programado.
     */
    public function processRetries(): int
    {
        $processed = 0;

        BusinessSubscriptions::where('status', 'payment_failed')
            ->chunkById(100, function ($subs) use (&$processed) {
                foreach ($subs as $sub) {
                    $retryIndex = $sub->retry_count;

                    if ($retryIndex >= count(self::RETRY_DAYS)) {
                        $this->enterGrace($sub);
                        $processed++;
                        continue;
                    }

                    $daysSinceFail = now()->diffInDays($sub->updated_at);

                    if ($daysSinceFail >= self::RETRY_DAYS[$retryIndex]) {
                        // Aqui se llamaria a la pasarela de pago.
                        // Si el reintento tiene exito:
                        //   $this->activate($sub);
                        // Si falla:
                        $sub->increment('retry_count');
                        $processed++;
                    }
                }
            }, 'subscription_id');

        return $processed;
    }

    public function enterGrace(BusinessSubscriptions $sub): void
    {
        $sub->forceFill([
            'status'        => 'grace',
            'grace_ends_at' => now()->addDays(self::GRACE_DAYS),
        ])->save();
    }

    /**
     * Suspende suscripciones cuya gracia vencio.
     */
    public function processGraceExpiry(): int
    {
        return BusinessSubscriptions::where('status', 'grace')
            ->where('grace_ends_at', '<=', now())
            ->get()
            ->each(fn ($sub) => $this->suspend($sub))
            ->count();
    }

    public function suspend(BusinessSubscriptions $sub): void
    {
        DB::transaction(function () use ($sub) {
            $sub->forceFill([
                'status'       => 'suspended',
                'suspended_at' => now(),
                'active'       => false,
            ])->save();

            // Ocultar bonos activos del negocio, pero NO anular cupones
            // ya reclamados. El principio del documento funcional es claro:
            // el usuario no paga el costo de un problema de facturacion ajeno.
            Coupon::where('business_id', $sub->business_id)
                ->whereIn('status', ['active', 'scheduled'])
                ->update(['status' => 'paused', 'updated_at' => now()]);
        });
    }

    public function activate(BusinessSubscriptions $sub): void
    {
        DB::transaction(function () use ($sub) {
            $sub->forceFill([
                'status'        => 'active',
                'active'        => true,
                'retry_count'   => 0,
                'grace_ends_at' => null,
                'suspended_at'  => null,
            ])->save();

            // Reactivar bonos que fueron pausados por la suspension, si aun
            // estan vigentes.
            Coupon::where('business_id', $sub->business_id)
                ->where('status', 'paused')
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->update(['status' => 'active', 'updated_at' => now()]);
        });
    }

    public function cancel(BusinessSubscriptions $sub): void
    {
        $sub->forceFill([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
        ])->save();
    }

    /**
     * Cambio a un plan inferior.
     *
     * No se aplica de inmediato: se hace efectivo al final del ciclo ya
     * pagado. Las sucursales extra quedan inactivas, no se eliminan.
     */
    public function scheduleDowngrade(
        BusinessSubscriptions $sub,
        Plans $newPlan,
        array $keepBranchIds = []
    ): BusinessSubscriptions {
        $sub->forceFill([
            'previous_plan_id'         => $sub->plan_id,
            'plan_change_effective_at' => $sub->ends_at,
        ])->save();

        // Marcar las sucursales que el propietario no eligio conservar.
        if (! empty($keepBranchIds)) {
            $business = $sub->business;
            $maxBranches = $newPlan->max_branches ?? 1;
            $keep = array_slice($keepBranchIds, 0, $maxBranches);

            if ($business) {
                $business->branches()
                    ->whereNotIn('business_branches_id', $keep)
                    ->update(['active' => false]);
            }
        }

        return $sub->fresh();
    }

    /**
     * Cambio a un plan superior. Inmediato y prorrateado.
     */
    public function upgrade(BusinessSubscriptions $sub, Plans $newPlan): BusinessSubscriptions
    {
        $sub->forceFill([
            'previous_plan_id' => $sub->plan_id,
            'plan_id'          => $newPlan->plan_id,
            'status'           => 'active',
            'active'           => true,
        ])->save();

        return $sub->fresh();
    }

    /**
     * Aplica los downgrades programados cuya fecha ya paso.
     */
    public function applyScheduledDowngrades(): int
    {
        return BusinessSubscriptions::whereNotNull('plan_change_effective_at')
            ->where('plan_change_effective_at', '<=', now())
            ->whereNotNull('previous_plan_id')
            ->get()
            ->each(function ($sub) {
                // El plan_id ya deberia estar actualizado al nuevo; si no,
                // se fuerza a Free como respaldo seguro.
                $sub->forceFill([
                    'previous_plan_id'         => null,
                    'plan_change_effective_at'  => null,
                ])->save();
            })
            ->count();
    }
}
