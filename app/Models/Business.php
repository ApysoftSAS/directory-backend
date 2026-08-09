<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'businesses';
    protected $primaryKey = 'business_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'category_id',
        'description',
        'address',
        'city_id',
        'country_id',
        'phone1',
        'phone2',
        'whatsapp',
        'email',
        'website',
        'logo',
        'images',
        'status',
        'schedule',
        'social_media',
        'tags',
        'lat',
        'lng',
    ];

    protected $casts = [
        'images' => 'array',
        'tags' => 'array',
        'social_media' => 'array',
        'schedule' => 'array',
        'lat' => 'float',
        'lng' => 'float',
    ];

    public function categoryRelation()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function businessBranches()
    {
        return $this->hasMany(BusinessBranches::class, 'business_id', 'business_id');
    }
    public function verifiedReviews()
    {
        return $this->hasMany(VerifiedReviewBusiness::class, 'business_id', 'business_id')
            ->where('approved', true);
    }

    public function activeSubscription()
    {
        return $this->hasOne(
            BusinessSubscriptions::class,
            'business_id',
            'business_id'
        )
            ->where('active', true)
            ->where('ends_at', '>=', now());
    }
    
    public function businessSubscription()
    {
        return $this->hasMany(
            BusinessSubscriptions::class,
            'business_id',
            'business_id'
        );
    }
public function latestSubscription()
{
    return $this->hasOne(
        BusinessSubscriptions::class,
        'business_id',
        'business_id'
    )
        ->where('starts_at', '<=', now())
        ->orderByDesc('ends_at');
}
    public function isPremium(): bool
    {
        return $this->activeSubscription !== null;
    }

    public function isFeatured(): bool
    {
        return $this->activeSubscription?->plan?->featured ?? false;
    }

        public function branches()
    {
        return $this->hasMany(
            BusinessBranches::class,
            'business_id',   // FK en business_branches
            'business_id'    // PK en businesses
        );
    }
}
