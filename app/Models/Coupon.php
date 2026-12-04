<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Bono o promocion publicada por un negocio.
 */
class Coupon extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'coupons';

    protected $primaryKey = 'coupon_id';

    public $incrementing = false;

    protected $keyType = 'string';

    // -----------------------------------------------------------------
    // Tipos y estados
    // -----------------------------------------------------------------

    public const TYPE_FLASH = 'flash';

    public const TYPE_WELCOME = 'welcome';

    public const TYPE_DISCOUNT = 'discount';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_EXHAUSTED = 'exhausted';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Estados desde los que un bono ya no puede volver a circulacion.
     */
    public const TERMINAL_STATUSES = [
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Estados que consumen cupo del plan.
     */
    public const CONSUMES_QUOTA = [
        self::STATUS_SCHEDULED,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
        self::STATUS_EXHAUSTED,
    ];

    protected $fillable = [
        'coupon_id',
        'business_id',
        'type',
        'title',
        'description',
        'terms',
        'discount_type',
        'discount_value',
        'starts_at',
        'ends_at',
        'time_windows',
        'total_stock',
        'max_per_user',
        'claim_validity_hours',
        'is_cumulative',
        'proximity_radius_km',
        'flash_duration_minutes',
        'city_id',
        'applies_to_all_branches',
        'status',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'starts_at'               => 'datetime',
        'ends_at'                 => 'datetime',
        'published_at'            => 'datetime',
        'exhausted_at'            => 'datetime',
        'time_windows'            => 'array',
        'is_cumulative'           => 'boolean',
        'applies_to_all_branches' => 'boolean',
        'discount_value'          => 'decimal:2',
    ];

    // -----------------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------------

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id', 'business_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id', 'city_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(
            BusinessBranches::class,
            'coupon_branches',
            'coupon_id',
            'business_branches_id'
        )->withTimestamps();
    }

    public function claims(): HasMany
    {
        return $this->hasMany(CouponClaim::class, 'coupon_id', 'coupon_id');
    }

    // -----------------------------------------------------------------
    // Scopes
    // -----------------------------------------------------------------

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function scopeConsumingQuota(Builder $query): Builder
    {
        return $query->whereIn('status', self::CONSUMES_QUOTA);
    }

    // -----------------------------------------------------------------
    // Estado
    // -----------------------------------------------------------------

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function hasStock(): bool
    {
        return $this->total_stock === null || $this->claimed_count < $this->total_stock;
    }

    public function remainingStock(): ?int
    {
        return $this->total_stock === null
            ? null
            : max(0, $this->total_stock - $this->claimed_count);
    }

    /**
     * Momento en que el bono deja de estar disponible.
     *
     * En una promocion flash manda el temporizador contado desde la
     * publicacion, aunque `ends_at` diga otra cosa: la urgencia es la esencia
     * del formato.
     */
    public function effectiveEndsAt(): ?Carbon
    {
        if ($this->type === self::TYPE_FLASH && $this->published_at && $this->flash_duration_minutes) {
            $flashEnd = $this->published_at->copy()->addMinutes($this->flash_duration_minutes);

            return $this->ends_at && $this->ends_at->lt($flashEnd) ? $this->ends_at : $flashEnd;
        }

        return $this->ends_at;
    }

    public function hasExpired(): bool
    {
        $end = $this->effectiveEndsAt();

        return $end !== null && $end->isPast();
    }

    /**
     * Vigencia del cupon individual una vez reclamado.
     */
    public function claimExpiresAt(): Carbon
    {
        if ($this->claim_validity_hours) {
            $byValidity = now()->addHours($this->claim_validity_hours);
            $end = $this->effectiveEndsAt();

            return $end && $end->lt($byValidity) ? $end : $byValidity;
        }

        return $this->effectiveEndsAt() ?? now()->addDays(30);
    }

    /**
     * ¿Estamos dentro de alguna franja horaria valida?
     *
     * Sin franjas configuradas, el bono aplica a cualquier hora.
     */
    public function isWithinTimeWindow(?Carbon $moment = null): bool
    {
        $windows = $this->time_windows;

        if (empty($windows) || ! is_array($windows)) {
            return true;
        }

        $moment ??= now();
        // 1 = lunes ... 7 = domingo
        $dayOfWeek = (int) $moment->isoWeekday();
        $time = $moment->format('H:i');

        foreach ($windows as $window) {
            $days = $window['days'] ?? [];

            if (! empty($days) && ! in_array($dayOfWeek, array_map('intval', $days), true)) {
                continue;
            }

            $from = $window['from'] ?? '00:00';
            $to   = $window['to'] ?? '23:59';

            if ($time >= $from && $time <= $to) {
                return true;
            }
        }

        return false;
    }

    /**
     * ¿Puede reclamarse ahora mismo? Devuelve el motivo si no.
     */
    public function claimBlockReason(): ?string
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return match ($this->status) {
                self::STATUS_PAUSED    => 'Este bono está pausado temporalmente.',
                self::STATUS_EXHAUSTED => 'Este bono se agotó.',
                self::STATUS_EXPIRED   => 'Este bono ya venció.',
                default                => 'Este bono no está disponible.',
            };
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Este bono aún no ha comenzado.';
        }

        if ($this->hasExpired()) {
            return 'Este bono ya venció.';
        }

        if (! $this->hasStock()) {
            return 'Este bono se agotó.';
        }

        if (! $this->isWithinTimeWindow()) {
            return 'Este bono solo está disponible en ciertos horarios.';
        }

        return null;
    }
}
