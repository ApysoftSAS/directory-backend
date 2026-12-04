<?php

namespace App\Console\Commands;

use App\Services\AccountDeletionService;
use Illuminate\Console\Command;

class ProcessAccountDeletions extends Command
{
    protected $signature = 'ubiky:process-account-deletions';
    protected $description = 'Ejecuta las eliminaciones de cuenta cuyo plazo de gracia venció';

    public function handle(AccountDeletionService $service): int
    {
        $count = $service->processScheduled();
        $this->info("Cuentas eliminadas: {$count}");
        return self::SUCCESS;
    }
}
