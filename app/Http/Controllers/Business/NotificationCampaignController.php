<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessNotificationCampaign;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\NotificationCampaign;
use App\Models\NotificationTemplate;
use App\Services\Notification\NotificationEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationCampaignController extends Controller
{
    public function __construct(
        private readonly NotificationEngine $engine
    ) {}

    public function index(string $businessId, Request $request): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $campaigns = NotificationCampaign::where('business_id', $business->business_id)
            ->with('coupon:coupon_id,title', 'template:notification_template_id,name')
            ->latest('created_at')
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'campaigns' => $campaigns,
            'quota'     => $this->engine->quotaSummary($business),
        ]);
    }

    public function store(Request $request, string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $data = $request->validate([
            'title'                    => ['required', 'string', 'max:150'],
            'coupon_id'                => ['nullable', 'uuid', 'exists:coupons,coupon_id'],
            'notification_template_id' => ['nullable', 'uuid', 'exists:notification_templates,notification_template_id'],
            'channels'                 => ['required', 'array', 'min:1'],
            'channels.*'               => ['string', 'in:app_push,web_push,email'],
            'scheduled_at'             => ['nullable', 'date', 'after:now'],
            'segmentation'             => ['nullable', 'array'],
            'segmentation.city_id'     => ['nullable', 'uuid'],
            'segmentation.category_ids'=> ['nullable', 'array'],
            'segmentation.favorites_only' => ['nullable', 'boolean'],
            'segmentation.radius_km'   => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $coupon   = isset($data['coupon_id']) ? Coupon::find($data['coupon_id']) : null;
        $template = isset($data['notification_template_id'])
            ? NotificationTemplate::where('active', true)->find($data['notification_template_id'])
            : null;

        $campaign = $this->engine->createCampaign(
            business: $business,
            title: $data['title'],
            coupon: $coupon,
            template: $template,
            segmentation: $data['segmentation'] ?? [],
            requestedChannels: $data['channels'],
            scheduledAt: $data['scheduled_at'] ?? null,
            createdBy: Auth::guard('api')->id(),
        );

        // Envio inmediato: encolar el job
        if (! $data['scheduled_at'] && $campaign->status === NotificationCampaign::STATUS_QUEUED) {
            ProcessNotificationCampaign::dispatch($campaign->notification_campaign_id);
        }

        return response()->json([
            'message'  => $campaign->status === NotificationCampaign::STATUS_CANCELLED
                ? 'No hay destinatarios que cumplan los criterios o se agotó el cupo.'
                : ($data['scheduled_at'] ? 'Campaña programada.' : 'Campaña en proceso de envío.'),
            'campaign' => $campaign,
            'quota'    => $this->engine->quotaSummary($business),
        ], 201);
    }

    public function show(string $campaignId): JsonResponse
    {
        $campaign = NotificationCampaign::with(['coupon:coupon_id,title', 'template:notification_template_id,name'])
            ->findOrFail($campaignId);
        $this->authorize('view', $campaign->business);

        $stats = $campaign->deliveries()
            ->selectRaw("status, count(*) as total")
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'campaign' => $campaign,
            'delivery_stats' => $stats,
        ]);
    }

    public function cancel(string $campaignId): JsonResponse
    {
        $campaign = NotificationCampaign::findOrFail($campaignId);
        $this->authorize('manageContent', $campaign->business);

        if (in_array($campaign->status, ['sent', 'cancelled'])) {
            return response()->json(['error' => 'Esta campaña ya finalizó.'], 422);
        }

        $campaign->forceFill(['status' => NotificationCampaign::STATUS_CANCELLED])->save();

        return response()->json(['message' => 'Campaña cancelada.']);
    }

    public function quota(string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        return response()->json($this->engine->quotaSummary($business));
    }

    public function templates(): JsonResponse
    {
        $templates = NotificationTemplate::where('active', true)
            ->select('notification_template_id', 'name', 'purpose', 'subject', 'body_push')
            ->orderBy('purpose')
            ->get();

        return response()->json($templates);
    }
}
