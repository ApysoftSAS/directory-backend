<?php

namespace App\Http\Controllers\Business;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessRating;
use App\Models\VerifiedReview;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BusinessReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews
    ) {}

    public function index(string $businessId, Request $request): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $reviews = VerifiedReview::where('business_id', $business->business_id)
            ->with('appUser:app_user_id,name,nickname')
            ->latest()
            ->paginate($request->integer('per_page', 15));

        $rating = BusinessRating::where('business_id', $business->business_id)->first();

        return response()->json([
            'reviews'        => $reviews,
            'average_rating' => $rating?->average_rating ?? 0,
            'review_count'   => $rating?->review_count ?? 0,
        ]);
    }

    public function reply(Request $request, string $reviewId): JsonResponse
    {
        $review = VerifiedReview::findOrFail($reviewId);
        $this->authorize('manageContent', $review->business);

        $data = $request->validate([
            'reply' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $review = $this->reviews->reply($review, $data['reply'], Auth::guard('api')->id());
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json(['message' => 'Respuesta publicada.', 'review' => $review]);
    }

    public function report(Request $request, string $reviewId): JsonResponse
    {
        $review = VerifiedReview::findOrFail($reviewId);
        $this->authorize('manageContent', $review->business);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->reviews->report($review, $data['reason']);

        return response()->json(['message' => 'Reseña reportada. El equipo la revisará.']);
    }
}
