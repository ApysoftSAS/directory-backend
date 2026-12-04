<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AnomalyAlert extends Model
{
    use HasUuids;

    protected $table = 'anomaly_alerts';
    protected $primaryKey = 'anomaly_alert_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'anomaly_alert_id', 'type', 'business_id', 'branch_validator_id',
        'app_user_id', 'description', 'metadata', 'reviewed',
        'reviewed_by', 'review_notes', 'reviewed_at',
    ];

    protected $casts = [
        'metadata'    => 'array',
        'reviewed'    => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function business() { return $this->belongsTo(Business::class, 'business_id', 'business_id'); }
}
