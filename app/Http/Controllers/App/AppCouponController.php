<?php

namespace App\Http\Controllers\App;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Services\CouponService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Bonos desde la aplicacion del consumidor.
 */
class AppCouponController extends Controller
{
    public function __construct(
        private readonly CouponService $coupons
    ) {}

    /**
     * Feed de bonos disponibles, ordenado por relevancia para este usuario.
     *
     * El orden importa mas que el filtro: un usuario con cincuenta bonos
     * disponibles solo mira los primeros. La prioridad es favoritos primero,
     * luego sus categorias de interes, y dentro de eso las promociones flash,
     * que son las que caducan.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $favoriteIds = $user->favorites()->pluck('business_id');
        $categoryIds = $user->categories()->pluck('categories.category_id');

        $query = Coupon::publiclyVisible()
            ->with(['business:business_id,name,logo,category_id,city_id,lat,lng', 'branches:business_branches_id,name'])
            ->whereHas('business', fn (Builder $q) => $q->where('status', 'approved'));

        // Ciudad: la del filtro explicito, o la del perfil del usuario.
        $cityId = $request->query('city_id', $user->city_id);

        if ($cityId) {
            $query->where(function (Builder $q) use ($cityId) {
                $q->whereNull('city_id')->orWhere('city_id', $cityId);
            })->whereHas('business', fn (Builder $q) => $q->where('city_id', $cityId));
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        if ($businessId = $request->query('business_id')) {
            $query->where('business_id', $businessId);
        }

        if ($request->boolean('only_favorites')) {
            $query->whereIn('business_id', $favoriteIds);
        }

        // Los bonos ya reclamados por este usuario no vuelven a aparecer en el
        // feed, para no ofrecerle algo que ya tiene.
        $query->whereNotIn('coupon_id', function ($sub) use ($user) {
            $sub->select('coupon_id')
                ->from('coupon_claims')
                ->where('app_user_id', $user->app_user_id)
                ->whereIn('status', [CouponClaim::STATUS_CLAIMED, CouponClaim::STATUS_REDEEMED]);
        });

        $favoriteList = $favoriteIds->all();
        $categoryList = $categoryIds->all();

        $query->orderByRaw(
            $this->caseIn('coupons.business_id', $favoriteList).' desc'
        );

        if (! empty($categoryList)) {
            $query->leftJoin('businesses as b_ord', 'b_ord.business_id', '=', 'coupons.business_id')
                ->orderByRaw($this->caseIn('b_ord.category_id', $categoryList).' desc')
                ->select('coupons.*');
        }

        $query->orderByRaw("case when coupons.type = 'flash' then 1 else 0 end desc")
            ->orderByDesc('coupons.published_at');

        $coupons = $query->paginate($request->integer('per_page', 20));

        // La distancia se calcula sobre la pagina ya obtenida, no en SQL: son
        // veinte filas y evita una expresion geoespacial distinta por motor de
        // base de datos.
        if ($user->lat && $user->lng) {
            $coupons->getCollection()->transform(function (Coupon $coupon) use ($user) {
                $coupon->distance_km = $this->distanceKm(
                    $user->lat, $user->lng,
                    $coupon->business?->lat, $coupon->business?->lng
                );

                return $coupon;
            });
        }

        return response()->json($coupons);
    }

    public function show(string $couponId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $coupon = Coupon::with(['business', 'branches'])->findOrFail($couponId);

        return response()->json([
            'coupon'       => $coupon,
            'can_claim'    => $coupon->claimBlockReason() === null,
            'block_reason' => $coupon->claimBlockReason(),
            'already_claimed' => CouponClaim::where('coupon_id', $couponId)
                ->where('app_user_id', $user->app_user_id)
                ->whereIn('status', [CouponClaim::STATUS_CLAIMED, CouponClaim::STATUS_REDEEMED])
                ->exists(),
        ]);
    }

    public function claim(string $couponId): JsonResponse
    {
        $user = Auth::guard('app')->user();
        $coupon = Coupon::findOrFail($couponId);

        try {
            $claim = $this->coupons->claim($coupon, $user);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Bono reclamado. Preséntalo en el negocio para canjearlo.',
            'claim'   => $claim->load('coupon.business:business_id,name,address,phone1'),
        ], 201);
    }

    /**
     * Mis bonos: por canjear, canjeados y vencidos.
     */
    public function myClaims(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $query = CouponClaim::where('app_user_id', $user->app_user_id)
            ->with(['coupon.business:business_id,name,logo,address,phone1'])
            ->latest('claimed_at');

        match ($request->query('filter', 'all')) {
            'pending'  => $query->pending(),
            'redeemed' => $query->where('status', CouponClaim::STATUS_REDEEMED),
            'expired'  => $query->where('status', CouponClaim::STATUS_EXPIRED),
            'expiring' => $query->expiringSoon(),
            default    => null,
        };

        return response()->json($query->paginate($request->integer('per_page', 20)));
    }

    public function showClaim(string $claimId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $claim = CouponClaim::with('coupon.business')
            ->where('app_user_id', $user->app_user_id)
            ->findOrFail($claimId);

        return response()->json([
            'claim'        => $claim,
            'is_redeemable' => $claim->isRedeemable(),
        ]);
    }

    public function returnClaim(string $claimId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $claim = CouponClaim::where('app_user_id', $user->app_user_id)->findOrFail($claimId);

        try {
            $claim = $this->coupons->returnClaim($claim);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Cupón devuelto. Queda disponible para otra persona.',
            'claim'   => $claim,
        ]);
    }

    public function summary(): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $counts = CouponClaim::where('app_user_id', $user->app_user_id)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'pending'  => CouponClaim::where('app_user_id', $user->app_user_id)->pending()->count(),
            'expiring' => CouponClaim::where('app_user_id', $user->app_user_id)->expiringSoon()->count(),
            'redeemed' => (int) ($counts[CouponClaim::STATUS_REDEEMED] ?? 0),
            'expired'  => (int) ($counts[CouponClaim::STATUS_EXPIRED] ?? 0),
        ]);
    }

    // -----------------------------------------------------------------
    // Apoyo
    // -----------------------------------------------------------------

    /**
     * Expresion `case when col in (...) then 1 else 0 end` con los valores ya
     * escapados. Se usa para ordenar sin exponer los identificadores a
     * interpolacion directa.
     */
    private function caseIn(string $column, array $values): string
    {
        if (empty($values)) {
            return '0';
        }

        $quoted = implode(',', array_map(fn ($v) => DB::getPdo()->quote((string) $v), $values));

        return "case when {$column} in ({$quoted}) then 1 else 0 end";
    }

    private function distanceKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earthRadius = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}
