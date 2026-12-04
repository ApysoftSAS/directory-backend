<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class AppUserVerificationCode extends Model
{
    use HasUuids;

    protected $table = 'app_user_verification_codes';

    protected $primaryKey = 'app_user_verification_code_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'app_user_verification_code_id',
        'app_user_id',
        'purpose',
        'code_hash',
        'destination',
        'attempts',
        'expires_at',
        'used_at',
        'ip_address',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at'    => 'datetime',
    ];

    /** Intentos fallidos permitidos por codigo antes de invalidarlo. */
    public const MAX_ATTEMPTS = 5;

    public function appUser()
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }

    public function isUsable(): bool
    {
        return $this->used_at === null
            && $this->attempts < self::MAX_ATTEMPTS
            && $this->expires_at->isFuture();
    }

    public function matches(string $plainCode): bool
    {
        return Hash::check($plainCode, $this->code_hash);
    }

    public function markUsed(): void
    {
        $this->forceFill(['used_at' => now()])->save();
    }

    public function registerFailedAttempt(): void
    {
        $this->increment('attempts');
    }
}
