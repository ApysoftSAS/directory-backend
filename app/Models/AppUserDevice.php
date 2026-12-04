<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AppUserDevice extends Model
{
    use HasUuids;

    protected $table = 'app_user_devices';

    protected $primaryKey = 'app_user_device_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'app_user_device_id',
        'app_user_id',
        'platform',
        'push_token',
        'push_token_hash',
        'device_name',
        'last_seen_at',
        'active',
    ];

    protected $casts = [
        'active'       => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function appUser()
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }

    /**
     * El token de push excede la longitud indexable de MySQL, asi que se
     * indexa por hash. Se calcula siempre aqui para que no haya dos formas
     * distintas de generarlo en el codigo.
     */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
