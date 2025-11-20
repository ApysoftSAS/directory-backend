<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Role extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'roles';
    protected $primaryKey = 'role_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'description',
        'active',
    ];
    
    public function modules()
    {
        return $this->belongsToMany(Module::class, 'modules_roles', 'role_id', 'module_id')
            ->withPivot('active', 'module_role_id');
    }
}
