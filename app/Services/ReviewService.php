<?php

namespace App\Services;

use App\Exceptions\CouponException;
use App\Models\AppUser;
use App\Models\BusinessRating;
use App\Models\CouponClaim;
use App\Models\SatisfactionSurvey;
use App\Models\VerifiedReview;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Reglas de las resenas verificadas.
 *
 * Diferenciador del producto: solo quien canjeo puede calificar. Se elimina
 * de raiz el problema de las resenas falsas de la competencia.
 */
class ReviewService
{
    /**
     * Solo puede resenar quien canjeo.
     *
     * @throws CouponException
     */
    public function createReview(
        CouponClaim $claim,
        AppUser $user,
        int $rating,
        ?string $comment = null
    ): VerifiedReview {
        if ($claim->app_user_id !== $user->app_user_id) {
            throw new CouponException('No puedes calificar un canje que no es tuyo.', 403);
        }

        if ($claim->status !== CouponClaim::STATUS_REDEEMED) {
            throw new CouponException('Solo puedes calificar después de haber canjeado el bono.');
        }

        if (VerifiedReview::where('coupon_claim_id', $claim->coupon_claim_id)->exists()) {
            throw new CouponException('Ya dejaste una reseña para este canje.');
        }

        if ($rating < 1 || $rating > 5) {
            throw new CouponException('La calificación debe estar entre 1 y 5.');
        }

        $coupon = $claim->coupon;

        $review = VerifiedReview::create([
            'verified_review_id' => (string) Str::uuid(),
            'business_id'        => $coupon->business_id,
            'app_user_id'        => $user->app_user_id,
            'coupon_claim_id'    => $claim->coupon_claim_id,
            'rating'             => $rating,
            'comment'            => $comment,
            'visible'            => true,
        ]);

        BusinessRating::recalculate($coupon->business_id);

        return $review;
    }

    /**
     * Respuesta del negocio. Solo una por resena.
     *
     * @throws CouponException
     */
    public function reply(
        VerifiedReview $review,
        string $replyText,
        string $repliedBy
    ): VerifiedReview {
        if ($review->business_reply !== null) {
            throw new CouponException('Esta reseña ya tiene respuesta.');
        }

        $review->forceFill([
            'business_reply' => $replyText,
            'replied_at'     => now(),
            'replied_by'     => $repliedBy,
        ])->save();

        return $review->fresh();
    }

    /**
     * Reportar una resena. La decision de retirarla es del SuperAdmin.
     */
    public function report(VerifiedReview $review, string $reason): VerifiedReview
    {
        $review->forceFill([
            'reported'      => true,
            'report_reason' => $reason,
        ])->save();

        return $review->fresh();
    }

    /**
     * Moderacion del SuperAdmin.
     */
    public function moderate(
        VerifiedReview $review,
        bool $visible,
        string $moderatedBy,
        ?string $notes = null
    ): VerifiedReview {
        $review->forceFill([
            'visible'          => $visible,
            'reported'         => false,
            'moderated_by'     => $moderatedBy,
            'moderation_notes' => $notes,
            'moderated_at'     => now(),
        ])->save();

        BusinessRating::recalculate($review->business_id);

        return $review->fresh();
    }

    /**
     * Crea y envia la encuesta tras un canje.
     *
     * Se llama desde el RedemptionService al completar un canje. El costo
     * del correo lo asume Ubiky.
     */
    public function createSurvey(CouponClaim $claim): SatisfactionSurvey
    {
        $coupon = $claim->coupon;

        $survey = SatisfactionSurvey::create([
            'satisfaction_survey_id' => (string) Str::uuid(),
            'coupon_claim_id' => $claim->coupon_claim_id,
            'app_user_id'     => $claim->app_user_id,
            'business_id'     => $coupon->business_id,
            'status'          => 'pending',
            'expires_at'      => now()->addDays(7),
        ]);

        // El envio real del correo de encuesta. En esta version se envia
        // inline; en produccion se encola.
        try {
            $user = $claim->appUser;
            $biz  = $coupon->business;

            Mail::send([], [], function ($message) use ($user, $biz) {
                $message->to($user->email)
                    ->subject("¿Cómo fue tu visita a {$biz->name}?")
                    ->html("<p>Hola {$user->name}, cuéntanos cómo fue tu experiencia en {$biz->name}.</p>"
                        . "<p>Tu opinión solo toma un minuto y ayuda a otros usuarios.</p>");
            });

            $survey->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        } catch (\Throwable $e) {
            // Si el correo falla, la encuesta queda pendiente pero no
            // bloquea el canje.
        }

        return $survey;
    }

    /**
     * Responde la encuesta y convierte en resena si tiene comentario.
     */
    public function answerSurvey(
        SatisfactionSurvey $survey,
        AppUser $user,
        int $score,
        ?string $feedback = null
    ): SatisfactionSurvey {
        if ($survey->app_user_id !== $user->app_user_id) {
            throw new CouponException('Esta encuesta no te corresponde.', 403);
        }

        if ($survey->status === 'answered') {
            throw new CouponException('Ya respondiste esta encuesta.');
        }

        if ($survey->expires_at->isPast()) {
            $survey->forceFill(['status' => 'expired'])->save();
            throw new CouponException('Esta encuesta expiró.');
        }

        $survey->forceFill([
            'score'       => $score,
            'feedback'    => $feedback,
            'status'      => 'answered',
            'answered_at' => now(),
        ])->save();

        // Si la encuesta tiene comentario, se convierte en resena verificada
        // automaticamente.
        $claim = $survey->claim;
        if ($claim && $claim->status === 'redeemed'
            && ! VerifiedReview::where('coupon_claim_id', $claim->coupon_claim_id)->exists()) {
            $this->createReview($claim, $user, $score, $feedback);
        }

        return $survey->fresh();
    }
}
