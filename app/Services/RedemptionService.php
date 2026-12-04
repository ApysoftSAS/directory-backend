<?php

namespace App\Services;

use App\Exceptions\CouponException;
use App\Models\AnomalyAlert;
use App\Models\BranchValidator;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\RedemptionLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Motor de canje y reversión.
 *
 * Toda validación y toda transición de estado del cupón al canjearse pasa por
 * aquí. El controlador solo traduce la entrada y la respuesta.
 */
class RedemptionService
{
    public function __construct(
        private readonly QrTokenService $qrTokens,
        private readonly SettingsService $settings
    ) {}

    // -----------------------------------------------------------------
    // Canje
    // -----------------------------------------------------------------

    /**
     * Canjea un cupón por su código de texto.
     *
     * @throws CouponException
     */
    public function redeemByCode(
        string $code,
        BranchValidator $validator,
        ?float $lat = null,
        ?float $lng = null,
        ?string $ip = null,
        string $method = 'online'
    ): CouponClaim {
        $claim = CouponClaim::where('code', $code)->first();

        if (! $claim) {
            throw new CouponException('El código no existe.', 404);
        }

        return $this->processRedemption($claim, $validator, $lat, $lng, $ip, $method);
    }

    /**
     * Canjea un cupón por el token del QR dinámico.
     *
     * @throws CouponException
     */
    public function redeemByQr(
        string $qrPayload,
        BranchValidator $validator,
        ?float $lat = null,
        ?float $lng = null,
        ?string $ip = null
    ): CouponClaim {
        $claimId = $this->qrTokens->parseAndVerify($qrPayload);

        if ($claimId === null) {
            throw new CouponException('El código QR expiró o no es válido. Pida al cliente que lo refresque.', 401);
        }

        $claim = CouponClaim::find($claimId);

        if (! $claim) {
            throw new CouponException('El cupón no existe.', 404);
        }

        return $this->processRedemption($claim, $validator, $lat, $lng, $ip, 'online');
    }

    /**
     * Núcleo del canje. Validaciones en orden estricto.
     *
     * @throws CouponException
     */
    private function processRedemption(
        CouponClaim $claim,
        BranchValidator $validator,
        ?float $lat,
        ?float $lng,
        ?string $ip,
        string $method
    ): CouponClaim {
        // 1. Estado del cupón
        if ($claim->status === CouponClaim::STATUS_REDEEMED) {
            throw new CouponException('Este cupón ya fue canjeado.');
        }

        if ($claim->status !== CouponClaim::STATUS_CLAIMED) {
            throw new CouponException(match ($claim->status) {
                CouponClaim::STATUS_EXPIRED   => 'Este cupón venció.',
                CouponClaim::STATUS_RETURNED  => 'El cliente devolvió este cupón.',
                CouponClaim::STATUS_CANCELLED => 'Este cupón fue anulado.',
                default                       => 'Este cupón no se puede canjear.',
            });
        }

        if ($claim->expires_at->isPast()) {
            // Pudo haber vencido entre la última corrida del cron y ahora.
            $claim->forceFill(['status' => CouponClaim::STATUS_EXPIRED])->save();
            throw new CouponException('Este cupón venció.');
        }

        // 2. El cupón pertenece a un bono de este negocio
        $coupon = $claim->coupon;

        if (! $coupon || $coupon->business_id !== $validator->business_id) {
            throw new CouponException('Este cupón no pertenece a su negocio.', 403);
        }

        // 3. Si el bono es de sede específica, la sucursal debe coincidir
        if (! $coupon->applies_to_all_branches) {
            $branchIds = $coupon->branches()->pluck('business_branches.business_branches_id')->toArray();

            if (! empty($branchIds) && ! in_array($validator->business_branches_id, $branchIds, true)) {
                throw new CouponException('Este bono no aplica en esta sucursal.');
            }
        }

        // 4. Franjas horarias
        if (! $coupon->isWithinTimeWindow()) {
            throw new CouponException('Este bono no está vigente en este horario.');
        }

        // 5. Acumulabilidad: verificar que no haya otro cupón no acumulable
        //    canjeado en la misma transacción (mismo usuario, misma fecha).
        $this->assertCumulability($claim, $coupon);

        // 6. Ejecutar el canje
        return DB::transaction(function () use ($claim, $coupon, $validator, $lat, $lng, $ip, $method) {
            $claim->forceFill([
                'status'             => CouponClaim::STATUS_REDEEMED,
                'redeemed_at'        => now(),
                'redeemed_branch_id' => $validator->business_branches_id,
                'redeemed_by'        => $validator->branch_validator_id,
            ])->save();

            // Incrementar redeemed_count del bono
            DB::table('coupons')
                ->where('coupon_id', $coupon->coupon_id)
                ->update([
                    'redeemed_count' => DB::raw('redeemed_count + 1'),
                    'updated_at'     => now(),
                ]);

            // Log
            RedemptionLog::create([
                'redemption_log_id'    => (string) Str::uuid(),
                'coupon_claim_id'      => $claim->coupon_claim_id,
                'branch_validator_id'  => $validator->branch_validator_id,
                'business_branches_id' => $validator->business_branches_id,
                'action'               => 'redeemed',
                'method'               => $method,
                'lat'                  => $lat,
                'lng'                  => $lng,
                'ip_address'           => $ip,
                'performed_at'         => now(),
            ]);

            // Detección de anomalías (no bloquea, solo alerta)
            $this->detectAnomalies($claim, $validator);

            return $claim->fresh()->load('coupon.business:business_id,name');
        });
    }

    // -----------------------------------------------------------------
    // Reversión
    // -----------------------------------------------------------------

    /**
     * Revierte un canje dentro de la ventana de 24 horas.
     *
     * @throws CouponException
     */
    public function reverse(
        CouponClaim $claim,
        string $reason,
        ?string $reversedBy = null,
        ?string $ip = null
    ): CouponClaim {
        if ($claim->status !== CouponClaim::STATUS_REDEEMED) {
            throw new CouponException('Solo se puede revertir un cupón ya canjeado.');
        }

        $windowHours = (int) $this->settings->get('coupons', 'reversal_window_hours', 24);

        if ($claim->redeemed_at->addHours($windowHours)->isPast()) {
            throw new CouponException(
                "La ventana de reversión de {$windowHours} horas ya cerró."
            );
        }

        if (mb_strlen(trim($reason)) < 5) {
            throw new CouponException('Indique el motivo de la reversión (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($claim, $reason, $reversedBy, $ip) {
            $claim->forceFill([
                'status'              => CouponClaim::STATUS_CANCELLED,
                'cancelled_at'        => now(),
                'cancellation_reason' => $reason,
            ])->save();

            // Devolver el canje al bono
            DB::table('coupons')
                ->where('coupon_id', $claim->coupon_id)
                ->where('redeemed_count', '>', 0)
                ->update([
                    'redeemed_count' => DB::raw('redeemed_count - 1'),
                    'updated_at'     => now(),
                ]);

            RedemptionLog::create([
                'redemption_log_id'    => (string) Str::uuid(),
                'coupon_claim_id'      => $claim->coupon_claim_id,
                'branch_validator_id'  => $claim->redeemed_by,
                'business_branches_id' => $claim->redeemed_branch_id,
                'action'               => 'reversed',
                'reason'               => $reason,
                'ip_address'           => $ip,
                'performed_at'         => now(),
            ]);

            return $claim->fresh();
        });
    }

    // -----------------------------------------------------------------
    // Acumulabilidad
    // -----------------------------------------------------------------

    /**
     * Verifica que el cupón se pueda canjear sin violar las reglas de
     * acumulabilidad del documento funcional:
     *
     *  - Flash nunca es acumulable.
     *  - Bienvenida no acumulable con otro descuento del mismo negocio.
     *  - No acumulable = no se combina con ningún otro bono en la misma visita.
     *  - Dos acumulables sí se combinan.
     *
     * "Misma visita" se define como el mismo día en la misma sucursal.
     *
     * @throws CouponException
     */
    private function assertCumulability(CouponClaim $claim, Coupon $coupon): void
    {
        // Si es acumulable y no es flash ni bienvenida, pasa directo.
        if ($coupon->is_cumulative && $coupon->type === Coupon::TYPE_DISCOUNT) {
            return;
        }

        // ¿Tiene otros cupones canjeados hoy en el mismo negocio?
        $otherRedeemed = CouponClaim::where('app_user_id', $claim->app_user_id)
            ->where('coupon_claim_id', '!=', $claim->coupon_claim_id)
            ->where('status', CouponClaim::STATUS_REDEEMED)
            ->whereDate('redeemed_at', today())
            ->whereHas('coupon', fn ($q) => $q->where('business_id', $coupon->business_id))
            ->exists();

        if (! $otherRedeemed) {
            return; // Primera transacción del día con este negocio.
        }

        if ($coupon->type === Coupon::TYPE_FLASH) {
            throw new CouponException('Las promociones flash no se combinan con otros bonos del mismo negocio.');
        }

        if ($coupon->type === Coupon::TYPE_WELCOME) {
            throw new CouponException('El bono de bienvenida no se combina con otro descuento del mismo negocio.');
        }

        if (! $coupon->is_cumulative) {
            throw new CouponException('Este bono no es acumulable con otros del mismo negocio.');
        }
    }

    // -----------------------------------------------------------------
    // Anomalías
    // -----------------------------------------------------------------

    private function detectAnomalies(CouponClaim $claim, BranchValidator $validator): void
    {
        // Muchos canjes del mismo validador en poco tiempo
        $recentByValidator = RedemptionLog::where('branch_validator_id', $validator->branch_validator_id)
            ->where('action', 'redeemed')
            ->where('performed_at', '>=', now()->subMinutes(5))
            ->count();

        if ($recentByValidator >= 10) {
            $this->createAlert('rapid_redemptions', $validator->business_id, [
                'branch_validator_id' => $validator->branch_validator_id,
                'validator_name'      => $validator->name,
                'count_in_5_min'      => $recentByValidator,
            ], "El validador {$validator->name} canjeó {$recentByValidator} cupones en 5 minutos.");
        }

        // Canje fuera de horario de la sucursal (simplificado: nocturno)
        $hour = (int) now()->format('H');
        $quietStart = (int) $this->settings->get('notifications', 'quiet_hours_start', '21:00');
        $quietStartH = (int) explode(':', (string) $quietStart)[0];

        if ($hour >= $quietStartH || $hour < 6) {
            $this->createAlert('off_hours', $validator->business_id, [
                'branch_validator_id' => $validator->branch_validator_id,
                'hour'                => now()->format('H:i'),
            ], "Canje registrado a las ".now()->format('H:i')." por {$validator->name}.");
        }
    }

    private function createAlert(string $type, ?string $businessId, array $metadata, string $description): void
    {
        // No duplicar alertas idénticas en la misma hora.
        $exists = AnomalyAlert::where('type', $type)
            ->where('business_id', $businessId)
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($exists) {
            return;
        }

        AnomalyAlert::create([
            'anomaly_alert_id' => (string) Str::uuid(),
            'type'             => $type,
            'business_id'      => $businessId,
            'description'      => $description,
            'metadata'         => $metadata,
        ]);
    }
}
