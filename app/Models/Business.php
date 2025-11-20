<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Business extends Model
{
    use HasFactory, HasUuids;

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
        'tags',// destacado, nuevo, Descuento,Abierto, Cerrado,Evento,Popular,Trending
        'lat',
        'lng', // 👈 asegúrate de tener este campo si hay relación
    ];

    protected $casts = [
        'images' => 'array',
        'tags' => 'array',
        'social_media' => 'array',
        'schedule' => 'array',
        'lat' => 'float',
        'lng' => 'float',
        'premium' => 'boolean',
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

    

}
