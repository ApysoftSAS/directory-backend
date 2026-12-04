<?php

namespace App\Http\Controllers\App;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Models\CouponClaim;
use App\Models\SatisfactionSurvey;
use App\Models\VerifiedReview;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Resenas y encuestas del consumidor.
 */
class AppReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviews
    ) {}

    /**
     * Deja una resena despues de canjear.
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'coupon_claim_id' => ['required', 'uuid', 'exists:coupon_claims,coupon_claim_id'],
            'rating'          => ['required', 'integer', 'between:1,5'],
            'comment'         => ['nullable', 'string', 'max:1000'],
        ]);

        $claim = CouponClaim::where('app_user_id', $user->app_user_id)
            ->findOrFail($data['coupon_claim_id']);

        try {
            $review = $this->reviews->createReview($claim, $user, $data['rating'], $data['comment']);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json(['message' => 'Reseña publicada.', 'review' => $review], 201);
    }

    /**
     * Mis resenas.
     */
    public function myReviews(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $reviews = VerifiedReview::where('app_user_id', $user->app_user_id)
            ->with('business:business_id,name,logo')
            ->latest()
            ->paginate($request->integer('per_page', 10));

        return response()->json($reviews);
    }

    /**
     * Responde una encuesta de satisfaccion.
     */
    public function answerSurvey(Request $request, string $surveyId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'score'    => ['required', 'integer', 'between:1,5'],
            'feedback' => ['nullable', 'string', 'max:1000'],
        ]);

        $survey = SatisfactionSurvey::findOrFail($surveyId);

        try {
            $survey = $this->reviews->answerSurvey($survey, $user, $data['score'], $data['feedback']);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json(['message' => 'Encuesta respondida. ¡Gracias!', 'survey' => $survey]);
    }

    /**
     * Encuestas pendientes del usuario.
     */
    public function pendingSurveys(): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $surveys = SatisfactionSurvey::where('app_user_id', $user->app_user_id)
            ->whereIn('status', ['pending', 'sent'])
            ->where('expires_at', '>', now())
            ->with('business:business_id,name,logo')
            ->latest()
            ->get();

        return response()->json($surveys);
    }
}
