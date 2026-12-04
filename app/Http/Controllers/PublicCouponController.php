<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Bonos visibles en el directorio publico, sin sesion.
 *
 * Es la vitrina: el visitante ve que hay para ganar antes de registrarse. Por
 * eso se muestra la oferta completa pero NO se entrega nada que permita
 * canjear: reclamar exige cuenta.
 */
class PublicCouponController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Coupon::publiclyVisible()
            ->with(['business:business_id,name,logo,address,category_id,city_id'])
            ->whereHas('business', fn (Builder $q) => $q->where('status', 'approved'));

        if ($cityId = $request->query('city_id')) {
            $query->whereHas('business', fn (Builder $q) => $q->where('city_id', $cityId));
        }

        if ($categoryId = $request->query('category_id')) {
            $query->whereHas('business', fn (Builder $q) => $q->where('category_id', $categoryId));
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        // Las promociones flash primero: son las que caducan.
        $query->orderByRaw("case when type = 'flash' then 1 else 0 end desc")
            ->orderByDesc('published_at');

        return response()->json(
            $query->paginate(min($request->integer('per_page', 12), 50))
        );
    }

    public function byBusiness(string $businessId): JsonResponse
    {
        $coupons = Coupon::publiclyVisible()
            ->where('business_id', $businessId)
            ->with('branches:business_branches_id,name')
            ->orderByDesc('published_at')
            ->get();

        return response()->json($coupons);
    }
}
