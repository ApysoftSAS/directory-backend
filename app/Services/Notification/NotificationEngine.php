<?php

namespace App\Services\Notification;

use App\Models\AppUser;
use App\Models\AppUserPreference;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\NotificationCampaign;
use App\Models\NotificationDelivery;
use App\Models\NotificationQuota;
use App\Models\NotificationTemplate;
use App\Services\PlanLimitService;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Motor de notificaciones.
 *
 * Cadena de validacion del documento funcional, en este orden estricto:
 *   1. Segmentacion (ciudad, categorias, favoritos, distancia)
 *   2. Preferencia del destinatario (opted_out, canales aceptados)
 *   3. Canal disponible en el plan del negocio
 *   4. Cupo de notificaciones del plan
 *   5. Topes globales de saturacion
 *   6. Franja de silencio nocturno
 *   7. Envio y registro
 */
class NotificationEngine
{
    public function __construct(
        private readonly PlanLimitService $planLimits,
        private readonly SettingsService $settings
    ) {}

    /**
     * Crea una campana, segmenta, genera las entregas y la encola.
     *
     * @param  array<string, mixed>  $segmentation
     * @param  array<string>         $requestedChannels
     */
    public function createCampaign(
        Business $business,
        string $title,
        ?Coupon $coupon = null,
        ?NotificationTemplate $template = null,
        array $segmentation = [],
        array $requestedChannels = ['app_push'],
        string $type = 'promotional',
        ?string $scheduledAt = null,
        ?string $createdBy = null,
        array $templateVars = []
    ): NotificationCampaign {
        $campaign = NotificationCampaign::create([
            'notification_campaign_id' => (string) Str::uuid(),
            'business_id'              => $business->business_id,
            'coupon_id'                => $coupon?->coupon_id,
            'notification_template_id' => $template?->notification_template_id,
            'title'                    => $title,
            'type'                     => $type,
            'trigger'                  => $scheduledAt ? 'scheduled' : 'immediate',
            'scheduled_at'             => $scheduledAt,
            'segmentation'             => $segmentation,
            'channels'                 => $requestedChannels,
            'status'                   => $scheduledAt ? NotificationCampaign::STATUS_QUEUED : NotificationCampaign::STATUS_DRAFT,
            'created_by'               => $createdBy,
        ]);

        if (! $scheduledAt) {
            $this->prepareCampaign($campaign, $business, $requestedChannels, $templateVars);
        }

        return $campaign->fresh();
    }

    /**
     * Segmenta, valida y genera los registros de entrega.
     */
    public function prepareCampaign(
        NotificationCampaign $campaign,
        ?Business $business = null,
        ?array $requestedChannels = null,
        array $templateVars = []
    ): void {
        $business ??= $campaign->business;
        $requestedChannels ??= $campaign->channels ?? ['app_push'];

        // 3. Canales que el plan permite
        $planChannels = $this->planLimits->availableChannels($business);
        $effectiveChannels = $campaign->isPromotional()
            ? array_intersect($requestedChannels, $planChannels)
            : $requestedChannels; // Transaccionales no dependen del plan

        if (empty($effectiveChannels)) {
            $campaign->forceFill(['status' => NotificationCampaign::STATUS_CANCELLED])->save();
            return;
        }

        // 1. Segmentacion
        $recipients = $this->segment($business, $campaign->segmentation ?? []);

        // 4. Cupo del plan (solo para promocionales)
        $maxUsers = $campaign->isPromotional()
            ? $this->planLimits->maxNotifiedUsers($business)
            : PHP_INT_MAX;

        $usedThisMonth = NotificationQuota::usedThisMonth($business->business_id);
        $availableQuota = max(0, $maxUsers - $usedThisMonth);

        if ($campaign->isPromotional() && $availableQuota <= 0) {
            $campaign->forceFill(['status' => NotificationCampaign::STATUS_CANCELLED])->save();
            return;
        }

        // Generar entregas
        $deliveryCount = 0;
        $insertBatch = [];

        $recipients->chunkById(500, function ($users) use (
            $campaign, $effectiveChannels, $availableQuota, &$deliveryCount, &$insertBatch
        ) {
            foreach ($users as $user) {
                if ($campaign->isPromotional() && $deliveryCount >= $availableQuota) {
                    break 2;
                }

                $prefs = $user->preferences;
                $channels = $this->resolveChannels($user, $prefs, $effectiveChannels, $campaign);

                foreach ($channels as $channelResult) {
                    $insertBatch[] = [
                        'notification_delivery_id'  => (string) Str::uuid(),
                        'notification_campaign_id'  => $campaign->notification_campaign_id,
                        'app_user_id'               => $user->app_user_id,
                        'channel'                   => $channelResult['channel'],
                        'status'                    => $channelResult['status'],
                        'skip_reason'               => $channelResult['skip_reason'],
                        'created_at'                => now(),
                        'updated_at'                => now(),
                    ];

                    if ($channelResult['status'] === 'pending') {
                        $deliveryCount++;
                    }
                }

                if (count($insertBatch) >= 500) {
                    DB::table('notification_deliveries')->insert($insertBatch);
                    $insertBatch = [];
                }
            }
        }, 'app_user_id');

        if (! empty($insertBatch)) {
            DB::table('notification_deliveries')->insert($insertBatch);
        }

        // Actualizar cupo
        if ($campaign->isPromotional() && $deliveryCount > 0) {
            NotificationQuota::consume($campaign->business_id, $deliveryCount);
        }

        $campaign->forceFill([
            'total_recipients' => $deliveryCount,
            'status'           => $deliveryCount > 0
                ? NotificationCampaign::STATUS_QUEUED
                : NotificationCampaign::STATUS_CANCELLED,
        ])->save();
    }

    /**
     * Segmentacion por ciudad, categorias, favoritos y proximidad.
     */
    private function segment(Business $business, array $criteria): Builder
    {
        $query = AppUser::where('status', 'active')
            ->with('preferences');

        // Ciudad del negocio o de la segmentacion
        $cityId = $criteria['city_id'] ?? $business->city_id;
        if ($cityId) {
            $query->where('city_id', $cityId);
        }

        // Categorias de interes
        if (! empty($criteria['category_ids'])) {
            $query->whereHas('categories', function ($q) use ($criteria) {
                $q->whereIn('categories.category_id', $criteria['category_ids']);
            });
        }

        // Solo favoritos del negocio
        if (! empty($criteria['favorites_only'])) {
            $query->whereHas('favorites', function ($q) use ($business) {
                $q->where('business_id', $business->business_id);
            });
        }

        // Proximidad
        if (! empty($criteria['radius_km']) && $business->lat && $business->lng) {
            $lat = (float) $business->lat;
            $lng = (float) $business->lng;
            $r = (int) $criteria['radius_km'];

            $query->whereNotNull('lat')->whereNotNull('lng')
                ->whereRaw(
                    "(6371 * acos(cos(radians(?)) * cos(radians(lat)) * cos(radians(lng) - radians(?)) + sin(radians(?)) * sin(radians(lat)))) <= ?",
                    [$lat, $lng, $lat, $r]
                );
        }

        return $query;
    }

    /**
     * Para un usuario concreto, decide por que canales se le envia y cuales
     * se saltan.
     *
     * @return array<int, array{channel: string, status: string, skip_reason: string|null}>
     */
    private function resolveChannels(
        AppUser $user,
        ?AppUserPreference $prefs,
        array $effectiveChannels,
        NotificationCampaign $campaign
    ): array {
        $results = [];

        foreach ($effectiveChannels as $channel) {
            // 2. Preferencia del destinatario
            if (! $prefs || $prefs->opted_out || ! $prefs->acceptsChannel($channel)) {
                $results[] = ['channel' => $channel, 'status' => 'skipped', 'skip_reason' => 'user_preference'];
                continue;
            }

            // 5. Topes de saturacion (solo promocionales)
            if ($campaign->isPromotional()) {
                $saturation = $this->checkSaturation($user, $campaign);
                if ($saturation !== null) {
                    $results[] = ['channel' => $channel, 'status' => 'skipped', 'skip_reason' => $saturation];
                    continue;
                }
            }

            // 6. Silencio nocturno (solo promocionales)
            if ($campaign->isPromotional() && $this->isQuietHours()) {
                $results[] = ['channel' => $channel, 'status' => 'skipped', 'skip_reason' => 'quiet_hours'];
                continue;
            }

            $results[] = ['channel' => $channel, 'status' => 'pending', 'skip_reason' => null];
        }

        return $results;
    }

    private function checkSaturation(AppUser $user, NotificationCampaign $campaign): ?string
    {
        $maxDay = (int) $this->settings->get('notifications', 'max_per_user_per_day', 3);
        $maxWeek = (int) $this->settings->get('notifications', 'max_per_business_per_week', 2);

        // Por dia, todos los negocios
        $todayCount = NotificationDelivery::where('app_user_id', $user->app_user_id)
            ->whereIn('status', ['sent', 'delivered', 'pending'])
            ->whereDate('created_at', today())
            ->whereHas('campaign', fn ($q) => $q->where('type', 'promotional'))
            ->count();

        if ($todayCount >= $maxDay) {
            return 'daily_limit';
        }

        // Por semana, este negocio
        $weekCount = NotificationDelivery::where('app_user_id', $user->app_user_id)
            ->whereIn('status', ['sent', 'delivered', 'pending'])
            ->where('created_at', '>=', now()->startOfWeek())
            ->whereHas('campaign', fn ($q) => $q
                ->where('type', 'promotional')
                ->where('business_id', $campaign->business_id)
            )->count();

        if ($weekCount >= $maxWeek) {
            return 'weekly_business_limit';
        }

        return null;
    }

    private function isQuietHours(): bool
    {
        $start = $this->settings->get('notifications', 'quiet_hours_start', '21:00');
        $end   = $this->settings->get('notifications', 'quiet_hours_end', '07:00');
        $now   = now()->format('H:i');

        if ($start < $end) {
            return $now >= $start && $now < $end;
        }

        return $now >= $start || $now < $end;
    }

    /**
     * Resumen de cupo y uso para el dashboard del negocio.
     */
    public function quotaSummary(Business $business): array
    {
        $max  = $this->planLimits->maxNotifiedUsers($business);
        $used = NotificationQuota::usedThisMonth($business->business_id);

        return [
            'max_per_month' => $max,
            'used'          => $used,
            'remaining'     => max(0, $max - $used),
            'channels'      => $this->planLimits->availableChannels($business),
            'resets_at'     => now()->endOfMonth()->toDateString(),
        ];
    }
}
