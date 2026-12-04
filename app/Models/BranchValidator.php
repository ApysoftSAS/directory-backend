<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

/**
 * Validador de sucursal.
 *
 * Es una cuenta mínima: solo puede validar canjes en su sucursal y ver el
 * historial de esa sucursal. No accede a facturación, métricas globales ni
 * puede crear bonos.
 */
class BranchValidator extends Authenticatable implements JWTSubject
{
    use HasUuids, SoftDeletes;

    protected $table = 'branch_validators';

    protected $primaryKey = 'branch_validator_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'branch_validator_id',
        'business_id',
        'business_branches_id',
        'name',
        'email',
        'password',
        'pin',
        'active',
        'created_by',
    ];

    protected $hidden = ['password', 'pin'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active'   => 'boolean',
        ];
    }

    // JWT

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'guard'        => 'validator',
            'validator_id' => $this->branch_validator_id,
            'business_id'  => $this->business_id,
            'branch_id'    => $this->business_branches_id,
        ];
    }

    // Relaciones

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id', 'business_id');
    }

    public function branch()
    {
        return $this->belongsTo(BusinessBranches::class, 'business_branches_id', 'business_branches_id');
    }

    public function redemptionLogs()
    {
        return $this->hasMany(RedemptionLog::class, 'branch_validator_id', 'branch_validator_id');
    }
}
