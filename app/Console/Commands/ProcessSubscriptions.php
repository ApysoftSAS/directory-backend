<?php

namespace App\Console\Commands;

use App\Services\SubscriptionService;
use Illuminate\Console\Command;

/**
 * Procesa reintentos de cobro, vencimientos de gracia y downgrades programados.
 *
 * Se ejecuta cada hora.
 */
class ProcessSubscriptions extends Command
{
    protected $signature = 'ubiky:process-subscriptions';
    protected $description = 'Procesa reintentos de cobro, gracia vencida y downgrades programados';

    public function handle(SubscriptionService $service): int
    {
        $retries    = $service->processRetries();
        $graced     = $service->processGraceExpiry();
        $downgrades = $service->applyScheduledDowngrades();

        $this->info("Reintentos procesados: {$retries}");
        $this->info("Gracias vencidas → suspendidas: {$graced}");
        $this->info("Downgrades aplicados: {$downgrades}");

        return self::SUCCESS;
    }
}
