<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BusinessRating extends Model
{
    use HasUuids;

    protected $table = 'business_ratings';
    protected $primaryKey = 'business_rating_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['business_rating_id', 'business_id', 'average_rating', 'review_count'];

    public function business() { return $this->belongsTo(Business::class, 'business_id', 'business_id'); }

    /**
     * Recalcula la calificacion del negocio a partir de las resenas visibles.
     */
    public static function recalculate(string $businessId): self
    {
        $stats = VerifiedReview::where('business_id', $businessId)
            ->where('visible', true)
            ->selectRaw('count(*) as cnt, coalesce(avg(rating), 0) as avg_rating')
            ->first();

        return static::updateOrCreate(
            ['business_id' => $businessId],
            [
                'business_rating_id' => (string) Str::uuid(),
                'average_rating'     => round((float) $stats->avg_rating, 2),
                'review_count'       => (int) $stats->cnt,
            ]
        );
    }
}
