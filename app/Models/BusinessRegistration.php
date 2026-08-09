<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessRegistration extends Model
{
    use HasFactory, HasUuids,SoftDeletes;

    protected $table = 'business_registrations';
    protected $primaryKey = 'business_registrations_id';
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
        'category_id',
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

    public function category()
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
}
