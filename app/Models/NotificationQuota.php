<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NotificationQuota extends Model
{
    use HasUuids;

    protected $table = 'notification_quotas';
    protected $primaryKey = 'notification_quota_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['notification_quota_id', 'business_id', 'year', 'month', 'used'];

    public static function consume(string $businessId, int $count = 1): void
    {
        $year = (int) now()->format('Y');
        $month = (int) now()->format('n');

        $existing = static::where('business_id', $businessId)
            ->where('year', $year)->where('month', $month)->first();

        if ($existing) {
            DB::table('notification_quotas')
                ->where('notification_quota_id', $existing->notification_quota_id)
                ->update(['used' => DB::raw("used + {$count}"), 'updated_at' => now()]);
        } else {
            static::create(['business_id' => $businessId, 'year' => $year, 'month' => $month, 'used' => $count]);
        }
    }

    public static function usedThisMonth(string $businessId): int
    {
        return (int) (static::where('business_id', $businessId)
            ->where('year', now()->format('Y'))
            ->where('month', now()->format('n'))
            ->value('used') ?? 0);
    }
}
