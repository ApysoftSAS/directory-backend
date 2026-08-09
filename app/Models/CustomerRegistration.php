<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class CustomerRegistration extends Model
{
     use HasFactory, HasUuids;

    protected $table = 'customer_registrations';
    protected $primaryKey = 'customer_registrations_id';       // clave primaria personalizada
    public $incrementing = false;             // no es autoincremental
    protected $keyType = 'string';            // UUID es string

    protected $fillable = [
        'name',
        'email',
        'phone',
        'country',
        'cities',
        'categories'
    ];

    protected $casts = [
        'cities' => 'array',
        'categories' => 'array'
    ];

}
