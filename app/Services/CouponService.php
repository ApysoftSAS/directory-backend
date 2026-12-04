<?php

namespace App\Services;

use App\Exceptions\CouponException;
use App\Models\AppUser;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\CouponClaim;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reglas del motor de bonos.
 *
 * Toda transicion de estado y todo reclamo pasa por aqui. Los controladores
 * solo validan la entrada y traducen la respuesta.
 */
class CouponService
{
    public function __construct(
        private readonly PlanLimitService $planLimits
    ) {}

    // -----------------------------------------------------------------
    // Cupo del plan
    // -----------------------------------------------------------------

    /**
     * Bonos que el negocio ya publico en el mes en curso.
     *
     * El cupo del plan se expresa como "bonos activos por mes", asi que se
     * cuenta por fecha de publicacion. Un bono cancelado o en borrador no
     * consume cupo; uno agotado si, porque ya se publico y ya notifico.
     */
    public function publishedThisMonth(Business $business): int
    {
        return Coupon::where('business_id', $business->business_id)
            ->consumingQuota()
            ->whereNotNull('published_at')
            ->whereBetween('published_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
    }

    public function remainingQuota(Business $business): int
    {
        return max(0, $this->planLimits->maxActiveCoupons($business) - $this->publishedThisMonth($business));
    }

    public function canPublish(Business $business): bool
    {
        return $this->remainingQuota($business) > 0;
    }

    // -----------------------------------------------------------------
    // Ciclo de vida del bono
    // -----------------------------------------------------------------

    /**
     * Publica un bono en borrador.
     *
     * @throws CouponException
     */
    public function publish(Coupon $coupon): Coupon
    {
        if (! in_array($coupon->status, [Coupon::STATUS_DRAFT, Coupon::STATUS_SCHEDULED], true)) {
            throw new CouponException('Solo se puede publicar un bono en borrador.');
        }

        $business = $coupon->business;

        if (! $this->canPublish($business)) {
            throw new CouponException(sprintf(
                'Alcanzó el cupo de %d bonos de su plan para este mes. Actualice su plan para publicar más.',
                $this->planLimits->maxActiveCoupons($business)
            ), 402);
        }

        $this->assertValidForPublishing($coupon);

        $publishedAt = now();

        // Un bono con fecha de inicio futura queda programado; el comando
        // ubiky:refresh-coupons lo activa cuando llegue el momento.
        $status = $coupon->starts_at && $coupon->starts_at->isFuture()
            ? Coupon::STATUS_SCHEDULED
            : Coupon::STATUS_ACTIVE;

        $coupon->forceFill([
            'status'       => $status,
            'published_at' => $coupon->published_at ?? $publishedAt,
        ])->save();

        return $coupon->fresh();
    }

    public function pause(Coupon $coupon): Coupon
    {
        if ($coupon->status !== Coupon::STATUS_ACTIVE) {
            throw new CouponException('Solo se puede pausar un bono activo.');
        }

        $coupon->forceFill(['status' => Coupon::STATUS_PAUSED])->save();

        return $coupon->fresh();
    }

    public function resume(Coupon $coupon): Coupon
    {
        if ($coupon->status !== Coupon::STATUS_PAUSED) {
            throw new CouponException('Solo se puede reanudar un bono pausado.');
        }

        if ($coupon->hasExpired()) {
            throw new CouponException('Este bono ya venció y no puede reanudarse.');
        }

        if (! $coupon->hasStock()) {
            throw new CouponException('Este bono se agotó y no puede reanudarse.');
        }

        $coupon->forceFill(['status' => Coupon::STATUS_ACTIVE])->save();

        return $coupon->fresh();
    }

    /**
     * Cancela un bono.
     *
     * Los cupones ya reclamados NO se anulan: el usuario tomo el bono de buena
     * fe y debe poder canjearlo. Cancelar solo retira la oferta de circulacion.
     */
    public function cancel(Coupon $coupon): Coupon
    {
        if ($coupon->isTerminal()) {
            throw new CouponException('Este bono ya está en un estado final.');
        }

        $coupon->forceFill(['status' => Coupon::STATUS_CANCELLED])->save();

        return $coupon->fresh();
    }

    // -----------------------------------------------------------------
    // Reclamo
    // -----------------------------------------------------------------

    /**
     * Reclama un bono para un usuario.
     *
     * El descuento de existencias se hace con un UPDATE condicional en lugar
     * de leer el contador y luego escribirlo. En una promocion flash pueden
     * llegar decenas de reclamos en el mismo segundo, y el patron
     * leer-comprobar-escribir permite que dos peticiones lean el mismo valor y
     * ambas pasen la validacion: eso es sobreventa. El UPDATE condicional deja
     * que la base decida, y solo una fila resulta afectada.
     *
     * @throws CouponException
     */
    public function claim(Coupon $coupon, AppUser $user): CouponClaim
    {
        if ($reason = $coupon->claimBlockReason()) {
            throw new CouponException($reason);
        }

        $this->assertUserEligible($coupon, $user);

        return DB::transaction(function () use ($coupon, $user) {
            $affected = DB::table('coupons')
                ->where('coupon_id', $coupon->coupon_id)
                ->where('status', Coupon::STATUS_ACTIVE)
                ->where(function ($q) {
                    $q->whereNull('total_stock')
                      ->orWhereColumn('claimed_count', '<', 'total_stock');
                })
                ->update([
                    'claimed_count' => DB::raw('claimed_count + 1'),
                    'updated_at'    => now(),
                ]);

            if ($affected === 0) {
                throw new CouponException('Este bono se agotó.');
            }

            $claim = CouponClaim::create([
                'coupon_claim_id' => (string) Str::uuid(),
                'coupon_id'   => $coupon->coupon_id,
                'app_user_id' => $user->app_user_id,
                'code'        => $this->generateClaimCode(),
                'status'      => CouponClaim::STATUS_CLAIMED,
                'claimed_at'  => now(),
                'expires_at'  => $coupon->claimExpiresAt(),
            ]);

            // Si este reclamo consumio la ultima existencia, el bono queda
            // agotado y deja de aparecer en el feed.
            $fresh = $coupon->fresh();

            if (! $fresh->hasStock()) {
                $fresh->forceFill([
                    'status'       => Coupon::STATUS_EXHAUSTED,
                    'exhausted_at' => now(),
                ])->save();
            }

            return $claim;
        });
    }

    /**
     * Devuelve un cupon y libera la existencia.
     */
    public function returnClaim(CouponClaim $claim): CouponClaim
    {
        if (! $claim->canBeReturned()) {
            throw new CouponException('Este cupón ya no se puede devolver.');
        }

        DB::transaction(function () use ($claim) {
            $claim->forceFill([
                'status'      => CouponClaim::STATUS_RETURNED,
                'returned_at' => now(),
            ])->save();

            DB::table('coupons')
                ->where('coupon_id', $claim->coupon_id)
                ->where('claimed_count', '>', 0)
                ->update([
                    'claimed_count' => DB::raw('claimed_count - 1'),
                    'updated_at'    => now(),
                ]);

            // Al liberarse una existencia, un bono agotado vuelve a circular
            // siempre que no haya vencido entretanto.
            $coupon = $claim->coupon()->first();

            if ($coupon && $coupon->status === Coupon::STATUS_EXHAUSTED && ! $coupon->hasExpired()) {
                $coupon->forceFill([
                    'status'       => Coupon::STATUS_ACTIVE,
                    'exhausted_at' => null,
                ])->save();
            }
        });

        return $claim->fresh();
    }

    // -----------------------------------------------------------------
    // Validaciones
    // -----------------------------------------------------------------

    /**
     * @throws CouponException
     */
    private function assertUserEligible(Coupon $coupon, AppUser $user): void
    {
        // El cupon de bienvenida es el mas atacado: basta crear cuentas nuevas
        // con correos distintos para reclamarlo una y otra vez. Exigir celular
        // verificado eleva el costo del abuso, porque un numero de telefono es
        // mucho mas caro de conseguir que un correo.
        if ($coupon->type === Coupon::TYPE_WELCOME && ! $user->hasVerifiedPhone()) {
            throw new CouponException(
                'Verifique su celular para reclamar este bono de bienvenida.',
                403
            );
        }

        $claimed = CouponClaim::where('coupon_id', $coupon->coupon_id)
            ->where('app_user_id', $user->app_user_id)
            ->whereIn('status', [
                CouponClaim::STATUS_CLAIMED,
                CouponClaim::STATUS_REDEEMED,
            ])
            ->count();

        if ($claimed >= $coupon->max_per_user) {
            throw new CouponException(
                $coupon->max_per_user === 1
                    ? 'Ya reclamó este bono.'
                    : sprintf('Alcanzó el límite de %d cupones de este bono.', $coupon->max_per_user)
            );
        }

        // El bono de bienvenida es, por definicion, para quien no ha canjeado
        // antes en ese negocio.
        if ($coupon->type === Coupon::TYPE_WELCOME && $this->hasRedeemedAtBusiness($user, $coupon->business_id)) {
            throw new CouponException('Este bono es solo para clientes nuevos del negocio.');
        }
    }

    private function hasRedeemedAtBusiness(AppUser $user, string $businessId): bool
    {
        return CouponClaim::where('app_user_id', $user->app_user_id)
            ->where('status', CouponClaim::STATUS_REDEEMED)
            ->whereHas('coupon', fn ($q) => $q->where('business_id', $businessId))
            ->exists();
    }

    /**
     * @throws CouponException
     */
    private function assertValidForPublishing(Coupon $coupon): void
    {
        if ($coupon->type === Coupon::TYPE_FLASH) {
            if (empty($coupon->flash_duration_minutes)) {
                throw new CouponException('Una promoción flash necesita una duración en minutos.');
            }

            if (empty($coupon->total_stock)) {
                throw new CouponException('Una promoción flash necesita un número limitado de canjes.');
            }

            if (empty($coupon->proximity_radius_km)) {
                throw new CouponException('Una promoción flash necesita un radio de proximidad.');
            }
        }

        if ($coupon->discount_type !== 'custom' && $coupon->discount_value === null) {
            throw new CouponException('Indique el valor del descuento.');
        }

        if ($coupon->ends_at && $coupon->starts_at && $coupon->ends_at->lte($coupon->starts_at)) {
            throw new CouponException('La fecha final debe ser posterior a la de inicio.');
        }

        if ($coupon->ends_at && $coupon->ends_at->isPast()) {
            throw new CouponException('La fecha final ya pasó.');
        }

        if (! $coupon->applies_to_all_branches && $coupon->branches()->count() === 0) {
            throw new CouponException('Seleccione al menos una sede donde aplique el bono.');
        }
    }

    /**
     * Codigo visible del cupon: 10 caracteres sin ambiguedades.
     *
     * Se excluyen I, O, 0 y 1 porque el codigo se dicta y se teclea en caja, y
     * confundirlos genera canjes fallidos.
     */
    private function generateClaimCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (CouponClaim::where('code', $code)->exists());

        return $code;
    }
}
