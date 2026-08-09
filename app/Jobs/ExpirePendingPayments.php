<?php

namespace App\Jobs;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExpirePendingPayments implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle()
    {
        $expired = Payment::where('status', 'PENDING')
            ->whereNull('finalized_at')
            ->where('created_at', '<', now()->subMinutes(2)) // ⏱ ajusta aquí
            ->update([
                'status' => 'EXPIRED',
            ]);

        logger()->info('Expired pending payments', [
            'count' => $expired,
        ]);
    }
}
