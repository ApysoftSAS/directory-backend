<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable, HasUuids, \App\Models\Concerns\HasRolesAndModules;

    protected $table = 'users';

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'failed_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'locked_until'      => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Asigna automáticamente un UUID al crear un usuario.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    public function userRoles()
    {
        return $this->hasMany(UserRole::class, 'user_id', 'user_id');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    public function allModules()
    {
        return $this->roles()
            ->with('modules')
            ->get()
            ->pluck('modules')
            ->flatten()
            ->unique('module_id')
            ->values();
    }

    public function getJWTCustomClaims()
    {
        // Roles del usuario
        $roles = $this->roles()->pluck('name');

        // Scopes generados a partir de los módulos activos
        // Formato: module:{name}:{type}:{url}
        $scopes = $this->allModules()
            ->where('active', 1)
            ->map(function ($module) {
                //return "module:{$module->name}:{$module->type}:{$module->url}";
                return "module:{$module->name};{$module->url}";
            })
            ->values();

        return [
            'guard'   => 'api',
            'user_id' => $this->user_id,
            'name'    => $this->name,
            'email'   => $this->email,
            'roles'   => $roles,   // Ej: ["Admin"]
            'scopes'  => $scopes,  // Ej: ["module:Index:public:/"]
        ];
    }
}
