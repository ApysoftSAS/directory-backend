<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;


class PlanDetail extends Model
{
      
    use HasFactory;

    protected $primaryKey = 'plan_details_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'plan_details_id',
        'plan_id',
        'feature_name',
        'description',
    ];

    protected $casts = [
        'status' => 'boolean'
    ];

    

    public function plan()
    {
        return $this->belongsTo(Plans::class, 'plan_id');
    }
}
