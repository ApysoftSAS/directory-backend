<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class City extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cities';
    protected $primaryKey = 'city_id';       // clave primaria personalizada
    public $incrementing = false;             // no es autoincremental
    protected $keyType = 'string';            // UUID es string

    protected $fillable = [
        'name',
        'country_id',
        'active',
    ];

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id', 'country_id');
    }
}
