<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VerifiedReview;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewModerationController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews
    ) {}

    public function reported(Request $request): JsonResponse
    {
        $reviews = VerifiedReview::where('reported', true)
            ->with(['business:business_id,name', 'appUser:app_user_id,name,nickname'])
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return response()->json($reviews);
    }

    public function moderate(Request $request, string $reviewId): JsonResponse
    {
        $review = VerifiedReview::findOrFail($reviewId);

        $data = $request->validate([
            'visible' => ['required', 'boolean'],
            'notes'   => ['nullable', 'string', 'max:500'],
        ]);

        $this->reviews->moderate($review, $data['visible'], Auth::guard('api')->id(), $data['notes']);

        return response()->json(['message' => $data['visible'] ? 'Reseña restaurada.' : 'Reseña ocultada.']);
    }
}
