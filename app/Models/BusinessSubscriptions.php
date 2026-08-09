<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BusinessSubscriptions extends Model
{
    use HasFactory;

    protected $primaryKey = 'subscription_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'subscription_id',
        'business_id',
        'plan_id',
        'starts_at',
        'ends_at',
        'active',
    ];

    protected $casts = [
        'starts_at' => 'date',
        'ends_at' => 'date',
        'active' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function plan()
    {
        return $this->belongsTo(Plans::class, 'plan_id');
    }

    public function isActive(): bool
    {
        return $this->active && $this->ends_at->isFuture();
    }
    public function activationLogs()
    {
        return $this->hasMany(SubscriptionActivationLogs::class, 'subscription_id');
    }
}
