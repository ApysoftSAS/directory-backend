<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Module extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'modules';
    protected $primaryKey = 'module_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'url',
        'type', // e.g., 'private', 'public', etc.
        'active',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'modules_roles', 'module_id', 'role_id')
                    ->withPivot('active', 'module_role_id');
    }

    public function modules()
    {
        return $this->belongsToMany(Module::class, 'modules_roles', 'role_id', 'module_id')
                    ->withPivot('active', 'module_role_id');
    }   
}
