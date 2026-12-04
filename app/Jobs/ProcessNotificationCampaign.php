<?php

namespace App\Jobs;

use App\Models\NotificationCampaign;
use App\Models\NotificationDelivery;
use App\Services\Notification\ChannelDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/**
 * Procesa una campana: toma los deliveries pendientes y los envia.
 *
 * Se ejecuta en la cola para no bloquear la peticion del negocio. Un envio
 * a 200 usuarios con tres canales genera hasta 600 llamadas a proveedores
 * externos, que no pueden correr en el hilo de la request.
 */
class ProcessNotificationCampaign implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        public string $campaignId
    ) {}

    public function handle(ChannelDispatcher $dispatcher): void
    {
        $campaign = NotificationCampaign::find($this->campaignId);

        if (! $campaign || $campaign->status === NotificationCampaign::STATUS_CANCELLED) {
            return;
        }

        $campaign->forceFill(['status' => NotificationCampaign::STATUS_SENDING])->save();

        $deliveredCount = 0;

        NotificationDelivery::where('notification_campaign_id', $campaign->notification_campaign_id)
            ->where('status', 'pending')
            ->chunkById(100, function ($deliveries) use ($campaign, $dispatcher, &$deliveredCount) {
                foreach ($deliveries as $delivery) {
                    $dispatcher->dispatch($delivery, $campaign);

                    if ($delivery->fresh()->status === 'sent') {
                        $deliveredCount++;
                    }
                }
            }, 'notification_delivery_id');

        $campaign->forceFill([
            'status'          => NotificationCampaign::STATUS_SENT,
            'delivered_count' => $deliveredCount,
            'sent_at'         => now(),
        ])->save();
    }
}
