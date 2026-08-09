<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class VerifiedReviewBusiness extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'verified_review_businesses';
    protected $primaryKey = 'verified_review_business_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'business_id',
        'user_name',
        'user_email',
        'rating',
        'comment',
        'verified',
        'approved',
        'response',
    ];

    protected $casts = [
        'verified' => 'boolean',
        'approved' => 'boolean',
        'response' => 'array',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id', 'business_id');
    }
}
