<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AppUserPreference extends Model
{
    use HasUuids;

    protected $table = 'app_user_preferences';

    protected $primaryKey = 'app_user_preference_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'app_user_preference_id',
        'app_user_id',
        'accepts_app_push',
        'accepts_web_push',
        'accepts_email',
        'opted_out',
    ];

    protected $casts = [
        'accepts_app_push' => 'boolean',
        'accepts_web_push' => 'boolean',
        'accepts_email'    => 'boolean',
        'opted_out'        => 'boolean',
    ];

    public function appUser()
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }

    /**
     * Canales por los que este usuario acepta recibir contenido promocional.
     *
     * `opted_out` gana sobre cualquier canal individual: si el usuario dijo
     * que no quiere nada, la lista queda vacia sin mirar las demas casillas.
     *
     * @return array<int, string>
     */
    public function acceptedChannels(): array
    {
        if ($this->opted_out) {
            return [];
        }

        return array_keys(array_filter([
            'app_push' => $this->accepts_app_push,
            'web_push' => $this->accepts_web_push,
            'email'    => $this->accepts_email,
        ]));
    }

    public function acceptsChannel(string $channel): bool
    {
        return in_array($channel, $this->acceptedChannels(), true);
    }
}
