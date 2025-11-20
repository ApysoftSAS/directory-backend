<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class SiteConfig extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'site_configs';
    protected $primaryKey = 'id';      // nombre de la PK
    public $incrementing = false;      // no es autoincremental
    protected $keyType = 'string';     // UUID es string

    protected $fillable = [
        'name',
        'logo',
        'primary_color',
        'secondary_color',
        'accent_color',
        'background_color',
        'text_color',
        'whatsapp_number',
        'active',
    ];
}
