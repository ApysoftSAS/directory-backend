<?php

namespace App\Console\Commands;

use App\Jobs\ProcessNotificationCampaign;
use App\Models\NotificationCampaign;
use App\Services\Notification\NotificationEngine;
use Illuminate\Console\Command;

/**
 * Dispara las campanas programadas cuya hora ya llego.
 *
 * Se ejecuta cada minuto. Las campanas quedan en estado queued desde su
 * creacion; este comando las prepara (segmenta y genera deliveries) y las
 * encola para envio.
 */
class ProcessScheduledCampaigns extends Command
{
    protected $signature = 'ubiky:process-scheduled-campaigns';
    protected $description = 'Procesa campañas de notificación programadas';

    public function handle(NotificationEngine $engine): int
    {
        $campaigns = NotificationCampaign::where('status', NotificationCampaign::STATUS_QUEUED)
            ->where('trigger', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->get();

        $this->info("Campañas programadas pendientes: {$campaigns->count()}");

        foreach ($campaigns as $campaign) {
            $engine->prepareCampaign($campaign);

            if ($campaign->fresh()->status === NotificationCampaign::STATUS_QUEUED) {
                ProcessNotificationCampaign::dispatch($campaign->notification_campaign_id);
                $this->line("  Despachada: {$campaign->title}");
            }
        }

        return self::SUCCESS;
    }
}
