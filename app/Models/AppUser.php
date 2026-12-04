<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * Usuario final de la aplicacion (consumidor).
 */
class AppUser extends Authenticatable implements JWTSubject
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'app_users';

    protected $primaryKey = 'app_user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'email',
        'name',
        'nickname',
        'phone',
        'password',
        'country_id',
        'city_id',
        'lat',
        'lng',
        'search_radius_km',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'locked_until'      => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'lat'               => 'float',
            'lng'               => 'float',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    // -----------------------------------------------------------------
    // JWT
    // -----------------------------------------------------------------

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * El claim `guard` es el que impide que un token de consumidor sirva en
     * los endpoints administrativos y viceversa. AppJwtMiddleware lo verifica
     * en cada peticion.
     */
    public function getJWTCustomClaims(): array
    {
        return [
            'guard'       => 'app',
            'app_user_id' => $this->app_user_id,
            'name'        => $this->name,
            'email'       => $this->email,
        ];
    }

    // -----------------------------------------------------------------
    // Relaciones
    // -----------------------------------------------------------------

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            Category::class,
            'app_user_categories',
            'app_user_id',
            'category_id'
        )->withTimestamps();
    }

    public function devices(): HasMany
    {
        return $this->hasMany(AppUserDevice::class, 'app_user_id', 'app_user_id');
    }

    public function preferences(): HasOne
    {
        return $this->hasOne(AppUserPreference::class, 'app_user_id', 'app_user_id');
    }

    public function consents(): HasMany
    {
        return $this->hasMany(AppUserConsent::class, 'app_user_id', 'app_user_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class, 'app_user_id', 'app_user_id');
    }

    public function favoriteBusinesses(): BelongsToMany
    {
        return $this->belongsToMany(
            Business::class,
            'favorites',
            'app_user_id',
            'business_id'
        )->withTimestamps();
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id', 'city_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'country_id');
    }

    // -----------------------------------------------------------------
    // Estado
    // -----------------------------------------------------------------

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function hasVerifiedPhone(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function hasPassword(): bool
    {
        return ! empty($this->password);
    }
}
