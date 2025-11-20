<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ModuleRole extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'modules_roles';
    protected $primaryKey = 'module_role_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'module_id',
        'role_id',
        'active',
    ];
}
