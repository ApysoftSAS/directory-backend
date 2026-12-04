<?php

namespace App\Console\Commands;

use App\Models\Coupon;
use App\Models\CouponClaim;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mantiene al dia los estados que dependen del paso del tiempo.
 *
 * Se ejecuta cada cinco minutos. Sin esto, un bono vencido seguiria
 * apareciendo como activo hasta que alguien lo tocara, y un cupon caducado
 * seguiria figurando como canjeable en el historial del usuario.
 *
 * Es idempotente: ejecutarlo dos veces seguidas no cambia nada la segunda vez.
 */
class RefreshCoupons extends Command
{
    protected $signature = 'ubiky:refresh-coupons';

    protected $description = 'Activa bonos programados y vence bonos y cupones caducados';

    public function handle(): int
    {
        $activated = $this->activateScheduled();
        $expired   = $this->expireCoupons();
        $flash     = $this->expireFlash();
        $claims    = $this->expireClaims();

        $this->info("Bonos activados: {$activated}");
        $this->info("Bonos vencidos por fecha: {$expired}");
        $this->info("Promociones flash terminadas: {$flash}");
        $this->info("Cupones vencidos: {$claims}");

        return self::SUCCESS;
    }

    private function activateScheduled(): int
    {
        return Coupon::where('status', Coupon::STATUS_SCHEDULED)
            ->where('starts_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->update(['status' => Coupon::STATUS_ACTIVE, 'updated_at' => now()]);
    }

    private function expireCoupons(): int
    {
        return Coupon::whereIn('status', [
                Coupon::STATUS_ACTIVE,
                Coupon::STATUS_SCHEDULED,
                Coupon::STATUS_PAUSED,
                Coupon::STATUS_EXHAUSTED,
            ])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => Coupon::STATUS_EXPIRED, 'updated_at' => now()]);
    }

    /**
     * El temporizador de una promocion flash corre desde su publicacion, no
     * desde `ends_at`, asi que necesita su propio calculo.
     */
    private function expireFlash(): int
    {
        $count = 0;

        Coupon::where('type', Coupon::TYPE_FLASH)
            ->whereIn('status', [Coupon::STATUS_ACTIVE, Coupon::STATUS_PAUSED, Coupon::STATUS_EXHAUSTED])
            ->whereNotNull('published_at')
            ->whereNotNull('flash_duration_minutes')
            ->chunkById(200, function ($coupons) use (&$count) {
                foreach ($coupons as $coupon) {
                    if ($coupon->hasExpired()) {
                        $coupon->forceFill(['status' => Coupon::STATUS_EXPIRED])->save();
                        $count++;
                    }
                }
            }, 'coupon_id');

        return $count;
    }

    private function expireClaims(): int
    {
        return DB::table('coupon_claims')
            ->where('status', CouponClaim::STATUS_CLAIMED)
            ->where('expires_at', '<=', now())
            ->update(['status' => CouponClaim::STATUS_EXPIRED, 'updated_at' => now()]);
    }
}
