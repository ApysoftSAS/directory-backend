<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class VerifiedReview extends Model
{
    use HasUuids;

    protected $table = 'verified_reviews';
    protected $primaryKey = 'verified_review_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'verified_review_id', 'business_id', 'app_user_id', 'coupon_claim_id',
        'rating', 'comment', 'business_reply', 'replied_at', 'replied_by',
        'visible', 'reported', 'report_reason',
        'moderated_by', 'moderation_notes', 'moderated_at',
    ];

    protected $casts = [
        'visible'      => 'boolean',
        'reported'     => 'boolean',
        'replied_at'   => 'datetime',
        'moderated_at' => 'datetime',
    ];

    public function business() { return $this->belongsTo(Business::class, 'business_id', 'business_id'); }
    public function appUser() { return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id'); }
    public function claim() { return $this->belongsTo(CouponClaim::class, 'coupon_claim_id', 'coupon_claim_id'); }

    /**
     * Representacion segura para el directorio publico.
     */
    public function toPublicArray(): array
    {
        return [
            'verified_review_id' => $this->verified_review_id,
            'rating'             => $this->rating,
            'comment'            => $this->comment,
            'business_reply'     => $this->business_reply,
            'replied_at'         => $this->replied_at,
            'user_name'          => $this->appUser?->nickname ?? $this->appUser?->name ?? 'Usuario',
            'coupon_title'       => $this->claim?->coupon?->title,
            'created_at'         => $this->created_at,
        ];
    }
}
