<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Country extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'countries';
    protected $primaryKey = 'country_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'code',
        'active',
    ];

    /**
     * Relación: un país tiene muchas ciudades
     */
    public function cities()
    {
        return $this->hasMany(City::class, 'country_id', 'country_id');
    }

    /**
     * (Opcional) Usa el UUID en el route model binding
     */
    public function getRouteKeyName()
    {
        return 'country_id';
    }
}
