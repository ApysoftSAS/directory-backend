<?php

namespace App\Services\Notification;

use App\Models\AppUser;
use App\Models\AppUserDevice;
use App\Models\NotificationCampaign;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envia un delivery individual por su canal.
 *
 * Los canales push (app y web) quedan como stubs que registran en el log.
 * La integracion real con FCM, OneSignal o el proveedor elegido se conecta
 * aqui sin tocar nada mas del sistema.
 */
class ChannelDispatcher
{
    public function dispatch(NotificationDelivery $delivery, NotificationCampaign $campaign): void
    {
        $user = $delivery->appUser;
        $template = $campaign->template;

        if (! $user || $user->status !== 'active') {
            $this->markFailed($delivery, 'inactive_user');
            return;
        }

        $vars = $this->buildVars($user, $campaign);

        try {
            $sent = match ($delivery->channel) {
                'app_push' => $this->sendPush($user, $template, $vars, 'app'),
                'web_push' => $this->sendPush($user, $template, $vars, 'web'),
                'email'    => $this->sendEmail($user, $template, $vars),
                default    => false,
            };

            if ($sent) {
                $delivery->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
            } else {
                $this->markFailed($delivery, 'send_failed');
            }
        } catch (\Throwable $e) {
            Log::error("Notification dispatch error: {$e->getMessage()}", [
                'delivery_id' => $delivery->notification_delivery_id,
                'channel'     => $delivery->channel,
            ]);
            $this->markFailed($delivery, 'exception');
        }
    }

    private function sendPush(AppUser $user, ?NotificationTemplate $template, array $vars, string $platform): bool
    {
        $devices = AppUserDevice::where('app_user_id', $user->app_user_id)
            ->where('platform', $platform)
            ->where('active', true)
            ->get();

        if ($devices->isEmpty()) {
            return false;
        }

        $body = $template ? $template->render($vars, 'body_push') : ($vars['title'] ?? 'Ubiky');

        foreach ($devices as $device) {
            // STUB: aqui se conecta FCM, OneSignal, Pusher, etc.
            // El token esta en $device->push_token
            Log::info('[Push stub]', [
                'platform'   => $platform,
                'token_hash' => substr($device->push_token_hash, 0, 12) . '...',
                'body'       => mb_substr($body, 0, 100),
            ]);
        }

        return true;
    }

    private function sendEmail(AppUser $user, ?NotificationTemplate $template, array $vars): bool
    {
        $subject = $template?->subject ?? $vars['title'] ?? 'Ubiky';
        $subject = $this->replaceVars($subject, $vars);

        $body = $template?->body_email ?? $template?->body_push ?? '';
        $body = $this->replaceVars($body, $vars);

        if (empty($body)) {
            return false;
        }

        Mail::send([], [], function ($message) use ($user, $subject, $body) {
            $message->to($user->email)
                ->subject($subject)
                ->html($body);
        });

        return true;
    }

    private function buildVars(AppUser $user, NotificationCampaign $campaign): array
    {
        $coupon   = $campaign->coupon;
        $business = $campaign->business;

        return [
            'user_name'     => $user->name,
            'business_name' => $business?->name ?? '',
            'coupon_title'  => $coupon?->title ?? '',
            'coupon_value'  => $coupon?->discount_value ? "{$coupon->discount_value}%" : '',
            'title'         => $campaign->title,
        ];
    }

    private function replaceVars(string $text, array $vars): string
    {
        foreach ($vars as $key => $value) {
            $text = str_replace("{{{$key}}}", (string) $value, $text);
        }
        return $text;
    }

    private function markFailed(NotificationDelivery $delivery, string $reason): void
    {
        $delivery->forceFill(['status' => 'failed', 'skip_reason' => $reason])->save();
    }
}
