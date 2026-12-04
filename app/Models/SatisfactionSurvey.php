<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SatisfactionSurvey extends Model
{
    use HasUuids;

    protected $table = 'satisfaction_surveys';
    protected $primaryKey = 'satisfaction_survey_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'satisfaction_survey_id', 'coupon_claim_id', 'app_user_id', 'business_id',
        'status', 'score', 'feedback', 'sent_at', 'answered_at', 'expires_at',
    ];

    protected $casts = [
        'sent_at'     => 'datetime',
        'answered_at' => 'datetime',
        'expires_at'  => 'datetime',
    ];

    public function claim() { return $this->belongsTo(CouponClaim::class, 'coupon_claim_id', 'coupon_claim_id'); }
    public function appUser() { return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id'); }
    public function business() { return $this->belongsTo(Business::class, 'business_id', 'business_id'); }
}
