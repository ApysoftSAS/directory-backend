<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BannerSite extends Model
{
   use HasFactory, HasUuids;

    protected $table = 'banner_sites';
    protected $primaryKey = 'banner_site_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'url',
        'businessName',
        'title',
        'description',
        'imageUrl',
        'link',
        'type',
        'active',
        'startDate',
        'endDate',
        'priority',
        'tag',
        'location',
    ];

    protected $casts = [
        'active' => 'boolean',
        'location' => 'array',
        'startDate' => 'date',
        'endDate' => 'date',
    ];
}
