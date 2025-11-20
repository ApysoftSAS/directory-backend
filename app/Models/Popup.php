<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Popup extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'image',
        'link',
        'start_date',
        'end_date',
        'frequency',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // 🚀 Indica que el ID no es autoincremental y que es tipo string
    public $incrementing = false;
    protected $keyType = 'string';

    // 🔥 Genera automáticamente el UUID al crear un nuevo registro
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($popup) {
            if (empty($popup->id)) {
                $popup->id = (string) Str::uuid();
            }
        });
    }
}
