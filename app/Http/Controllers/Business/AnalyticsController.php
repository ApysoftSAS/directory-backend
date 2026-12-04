<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessRating;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\NotificationCampaign;
use App\Models\NotificationQuota;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard de analitica del negocio.
 *
 * La metrica que sostiene la venta: cuantos clientes le llevo Ubiky y a que
 * costo por canje.
 */
class AnalyticsController extends Controller
{
    public function __construct(
        private readonly PlanLimitService $planLimits
    ) {}

    public function dashboard(string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        // Bonos
        $couponStats = Coupon::where('business_id', $businessId)
            ->selectRaw("
                count(*) as total,
                sum(case when status = 'active' then 1 else 0 end) as active,
                sum(claimed_count) as total_claimed,
                sum(redeemed_count) as total_redeemed
            ")->first();

        $totalClaimed  = (int) ($couponStats->total_claimed ?? 0);
        $totalRedeemed = (int) ($couponStats->total_redeemed ?? 0);

        // Conversion global
        $conversionRate = $totalClaimed > 0
            ? round($totalRedeemed / $totalClaimed * 100, 2) : 0;

        // Canjes por mes (ultimos 6 meses)
        $monthlyRedemptions = CouponClaim::whereHas('coupon', fn ($q) => $q->where('business_id', $businessId))
            ->where('status', 'redeemed')
            ->where('redeemed_at', '>=', now()->subMonths(6))
            ->selectRaw("DATE_FORMAT(redeemed_at, '%Y-%m') as month, count(*) as total")
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        // Rating
        $rating = BusinessRating::where('business_id', $businessId)->first();

        // Notificaciones
        $notifUsed = NotificationQuota::usedThisMonth($businessId);
        $notifMax  = $this->planLimits->maxNotifiedUsers($business);

        // Campanas recientes
        $recentCampaigns = NotificationCampaign::where('business_id', $businessId)
            ->where('status', 'sent')
            ->latest('sent_at')
            ->take(5)
            ->get(['title', 'total_recipients', 'delivered_count', 'redeemed_from_campaign', 'sent_at']);

        return response()->json([
            'coupons' => [
                'total'           => (int) $couponStats->total,
                'active'          => (int) $couponStats->active,
                'total_claimed'   => $totalClaimed,
                'total_redeemed'  => $totalRedeemed,
                'conversion_rate' => $conversionRate,
            ],
            'monthly_redemptions' => $monthlyRedemptions,
            'rating' => [
                'average' => $rating?->average_rating ?? 0,
                'count'   => $rating?->review_count ?? 0,
            ],
            'notifications' => [
                'used'      => $notifUsed,
                'max'       => $notifMax,
                'remaining' => max(0, $notifMax - $notifUsed),
            ],
            'recent_campaigns' => $recentCampaigns,
            'plan' => $this->planLimits->summary($business),
        ]);
    }
}
