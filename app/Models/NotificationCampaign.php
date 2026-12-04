<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class NotificationCampaign extends Model
{
    use HasUuids;

    protected $table = 'notification_campaigns';
    protected $primaryKey = 'notification_campaign_id';
    public $incrementing = false;
    protected $keyType = 'string';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'notification_campaign_id', 'business_id', 'coupon_id',
        'notification_template_id', 'title', 'type', 'trigger',
        'scheduled_at', 'segmentation', 'channels', 'status',
        'total_recipients', 'delivered_count', 'sent_at', 'created_by',
    ];

    protected $casts = [
        'segmentation' => 'array', 'channels' => 'array',
        'scheduled_at' => 'datetime', 'sent_at' => 'datetime',
    ];

    public function business() { return $this->belongsTo(Business::class, 'business_id', 'business_id'); }
    public function coupon() { return $this->belongsTo(Coupon::class, 'coupon_id', 'coupon_id'); }
    public function template() { return $this->belongsTo(NotificationTemplate::class, 'notification_template_id', 'notification_template_id'); }
    public function deliveries() { return $this->hasMany(NotificationDelivery::class, 'notification_campaign_id', 'notification_campaign_id'); }

    public function isPromotional(): bool { return $this->type === 'promotional'; }
}
