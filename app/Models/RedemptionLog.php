<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RedemptionLog extends Model
{
    use HasUuids;

    protected $table = 'redemption_logs';
    protected $primaryKey = 'redemption_log_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'redemption_log_id', 'coupon_claim_id', 'branch_validator_id',
        'business_branches_id', 'action', 'method', 'lat', 'lng',
        'reason', 'ip_address', 'performed_at',
    ];

    protected $casts = ['performed_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];

    public function claim() { return $this->belongsTo(CouponClaim::class, 'coupon_claim_id', 'coupon_claim_id'); }
    public function validator() { return $this->belongsTo(BranchValidator::class, 'branch_validator_id', 'branch_validator_id'); }
    public function branch() { return $this->belongsTo(BusinessBranches::class, 'business_branches_id', 'business_branches_id'); }
}
