<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationDelivery extends Model
{
    use HasUuids;

    protected $table = 'notification_deliveries';
    protected $primaryKey = 'notification_delivery_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'notification_delivery_id', 'notification_campaign_id', 'app_user_id',
        'channel', 'status', 'skip_reason', 'sent_at', 'delivered_at',
        'opened_at', 'clicked_at', 'attributed_claim_id',
    ];

    protected $casts = [
        'sent_at' => 'datetime', 'delivered_at' => 'datetime',
        'opened_at' => 'datetime', 'clicked_at' => 'datetime',
    ];

    public function campaign() { return $this->belongsTo(NotificationCampaign::class, 'notification_campaign_id', 'notification_campaign_id'); }
    public function appUser() { return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id'); }
}
