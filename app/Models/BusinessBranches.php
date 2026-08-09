<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BusinessBranches extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'business_branches';
    protected $primaryKey = 'business_branches_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'business_id',
        'address',
        'city_id',
        'country_id',
        'phone1',
        'phone2',
        'whatsapp',
        'email',
        'images',
        'status',
        'schedule',
        'social_media',
        'lat',
        'lng', 
    ];

    protected $casts = [
        'images' => 'array',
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

    public function verifiedReviews()
    {
        return $this->hasMany(VerifiedReviewBusiness::class, 'business_id', 'business_id')
        ->where('approved', true);
    }

    
}
