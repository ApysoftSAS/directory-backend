<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BusinessSubscriptions;

class ExpireSubscriptions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:expire-subscriptions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        BusinessSubscriptions::where('ends_at', '<', now())
            ->where('active', true)
            ->update(['active' => false]);
    }
}
