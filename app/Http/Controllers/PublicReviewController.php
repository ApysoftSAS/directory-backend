<?php

namespace App\Http\Controllers;

use App\Models\BusinessRating;
use App\Models\VerifiedReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Resenas visibles en el directorio publico.
 */
class PublicReviewController extends Controller
{
    public function byBusiness(string $businessId, Request $request): JsonResponse
    {
        $reviews = VerifiedReview::where('business_id', $businessId)
            ->where('visible', true)
            ->with(['appUser:app_user_id,name,nickname', 'claim.coupon:coupon_id,title'])
            ->latest()
            ->paginate($request->integer('per_page', 10));

        $rating = BusinessRating::where('business_id', $businessId)->first();

        $reviews->getCollection()->transform(fn ($r) => $r->toPublicArray());

        return response()->json([
            'reviews'        => $reviews,
            'average_rating' => $rating?->average_rating ?? 0,
            'review_count'   => $rating?->review_count ?? 0,
        ]);
    }
}
