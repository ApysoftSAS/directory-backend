<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Plans extends Model
{
    use HasFactory;

    protected $primaryKey = 'plan_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'plan_id',
        'name',
        'price',
        'tax_percentage',
        'duration_days',
        'featured',
        'benefits',
    ];

    protected $casts = [
        'featured' => 'boolean',
        'visible' => 'boolean',
        'status' => 'boolean',
        'tax_percentage' => 'decimal:2',
        'tax_included' => 'boolean',
        'benefits' => 'array',
    ];

    public function subscriptions()
    {
        return $this->hasMany(BusinessSubscriptions::class, 'plan_id');
    }

    public function details()
    {
        return $this->hasMany(PlanDetail::class, 'plan_id');
    }

    public function discounts()
    {
        return $this->hasMany(PlanDiscount::class, 'plan_id');
    }

    
}
