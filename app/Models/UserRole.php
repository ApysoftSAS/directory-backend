<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class UserRole extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'user_roles';
    protected $primaryKey = 'user_role_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'user_id',
        'role_id',
    ];

    /**
     * Relaciones
     */

    // Un UserRole pertenece a un usuario
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // Un UserRole pertenece a un rol
    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'role_id');
    }
}
