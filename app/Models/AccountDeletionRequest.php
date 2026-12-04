<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountDeletionRequest extends Model
{
    use HasUuids;

    protected $table = 'account_deletion_requests';
    protected $primaryKey = 'account_deletion_request_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'account_deletion_request_id', 'app_user_id', 'status',
        'reason', 'requested_at', 'scheduled_for', 'completed_at',
    ];

    protected $casts = [
        'requested_at'  => 'datetime',
        'scheduled_for' => 'datetime',
        'completed_at'  => 'datetime',
    ];

    public function appUser() { return $this->belongsTo(AppUser::class, 'app_user_id', 'app_user_id'); }
}
