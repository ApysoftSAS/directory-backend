<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class CompanyBranch extends Model
{ 
    use HasFactory, HasUuids;

    protected $table = 'company_branches';
    protected $primaryKey = 'company_branch_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [      
        'name',
        'address',
        'business_id',
        'city_id',
        'country_id',
        'phone1',
        'whatsapp',
        'images',
        'status',
        'schedule',
        'lat',
        'lng', 
    ];
        protected $casts = [
        'images' => 'array',
        'schedule' => 'array',
        'lat' => 'float',
        'lng' => 'float',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

}
