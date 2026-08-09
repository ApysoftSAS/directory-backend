<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;


class SubscriptionActivationLogs extends Model
{
 use HasUuids;

    protected $table = 'subscription_activation_logs';
    protected $primaryKey = 'log_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'subscription_id',
        'business_id',
        'plan_id',
        'reason_code',
        'observation',
        'transaction_id',
        'proof_url',
        'payment_id',
        'activated_by_admin_id',
        'activated_at',
    ];

    protected $casts = [
        'activated_at' => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(BusinessSubscriptions::class, 'subscription_id', 'subscription_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plans::class, 'plan_id', 'plan_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id', 'payment_id');
    }
}
