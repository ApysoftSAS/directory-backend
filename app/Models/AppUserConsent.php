<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro de consentimiento. Tabla de solo insercion: nunca se actualiza ni
 * se borra una fila, para poder reconstruir el estado del permiso en
 * cualquier fecha pasada.
 */
class AppUserConsent extends Model
{
    use HasUuids;

    protected $table = 'app_user_consents';

    protected $primaryKey = 'app_user_consent_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'app_user_consent_id',
        'app_user_id',
        'channel',
        'action',
        'terms_version',
        'ip_address',
        'user_agent',
        'source',
        // Se permiten explicitamente para que la migracion de registros
        // historicos conserve la fecha real del consentimiento en lugar de
        // sellarlos todos con la fecha de la migracion.
        'created_at',
        'updated_at',
    ];

    public function appUser()
    {
        return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id');
    }
}
