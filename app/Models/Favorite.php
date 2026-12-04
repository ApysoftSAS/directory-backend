<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    use HasUuids;

    protected $table = 'favorites';

    protected $primaryKey = 'favorite_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'favorite_id',
        'app_user_id',
        'business_id',
    ];

    public function appUser()
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id', 'business_id');
    }
}
