<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids; 

class Tags extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'tags';
    protected $primaryKey = 'tag_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'slug',
        'type',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
