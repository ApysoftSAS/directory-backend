<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cupon individual: el derecho concreto de un usuario sobre un bono.
 */
class CouponClaim extends Model
{
    use HasUuids;

    protected $table = 'coupon_claims';

    protected $primaryKey = 'coupon_claim_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public const STATUS_CLAIMED = 'claimed';

    public const STATUS_REDEEMED = 'redeemed';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'coupon_claim_id',
        'coupon_id',
        'app_user_id',
        'code',
        'status',
        'claimed_at',
        'expires_at',
        'redeemed_at',
        'returned_at',
        'cancelled_at',
        'redeemed_branch_id',
        'redeemed_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'claimed_at'   => 'datetime',
        'expires_at'   => 'datetime',
        'redeemed_at'  => 'datetime',
        'returned_at'  => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id', 'coupon_id');
    }

    public function appUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CLAIMED)
            ->where('expires_at', '>', now());
    }

    public function scopeExpiringSoon(Builder $query, int $hours = 24): Builder
    {
        return $query->pending()->where('expires_at', '<=', now()->addHours($hours));
    }

    // -----------------------------------------------------------------
    // Estado
    // -----------------------------------------------------------------

    public function isPending(): bool
    {
        return $this->status === self::STATUS_CLAIMED && $this->expires_at->isFuture();
    }

    public function isRedeemable(): bool
    {
        return $this->isPending();
    }

    /**
     * Solo un cupon vigente y no canjeado puede devolverse. Devolver libera
     * el cupo para otro usuario, asi que no puede permitirse sobre uno ya
     * consumido.
     */
    public function canBeReturned(): bool
    {
        return $this->isPending();
    }
}
