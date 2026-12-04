<?php

namespace App\Http\Controllers\Business;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Services\CouponService;
use App\Services\PlanLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Gestion de bonos desde el dashboard del negocio.
 */
class CouponController extends Controller
{
    public function __construct(
        private readonly CouponService $coupons,
        private readonly PlanLimitService $planLimits
    ) {}

    public function index(Request $request, string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $query = Coupon::where('business_id', $business->business_id)
            ->with('branches:business_branches_id,name')
            ->withCount(['claims as redeemed_claims' => fn ($q) => $q->where('status', CouponClaim::STATUS_REDEEMED)])
            ->latest('created_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        return response()->json([
            'coupons' => $query->paginate($request->integer('per_page', 15)),
            'quota'   => $this->quotaPayload($business),
        ]);
    }

    public function show(string $couponId): JsonResponse
    {
        $coupon = Coupon::with(['branches', 'business'])->findOrFail($couponId);
        $this->authorize('view', $coupon);

        return response()->json($coupon);
    }

    public function store(Request $request, string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        $data = $this->validated($request);

        // Se avisa del cupo al crear, aunque el bloqueo real ocurra al
        // publicar: un negocio puede preparar borradores sin gastar cupo, pero
        // conviene que sepa desde el principio si podrá publicarlos.
        $coupon = DB::transaction(function () use ($business, $data) {
            $coupon = Coupon::create(array_merge($data, [
                'coupon_id'   => (string) Str::uuid(),
                'business_id' => $business->business_id,
                'status'      => Coupon::STATUS_DRAFT,
                'created_by'  => Auth::guard('api')->id(),
            ]));

            if (! empty($data['branch_ids'])) {
                $this->syncBranches($coupon, $business, $data['branch_ids']);
            }

            return $coupon;
        });

        return response()->json([
            'message' => 'Bono creado como borrador.',
            'coupon'  => $coupon->load('branches'),
            'quota'   => $this->quotaPayload($business),
        ], 201);
    }

    public function update(Request $request, string $couponId): JsonResponse
    {
        $coupon = Coupon::findOrFail($couponId);
        $this->authorize('update', $coupon);

        if ($coupon->isTerminal()) {
            return response()->json(['error' => 'Un bono vencido o cancelado no se puede editar.'], 422);
        }

        $data = $this->validated($request, $coupon);

        // Reducir las existencias por debajo de lo ya reclamado dejaria el
        // contador en un estado imposible.
        if (isset($data['total_stock']) && $data['total_stock'] !== null
            && $data['total_stock'] < $coupon->claimed_count) {
            return response()->json([
                'error' => sprintf(
                    'Ya se reclamaron %d cupones; las existencias no pueden ser menores.',
                    $coupon->claimed_count
                ),
            ], 422);
        }

        $coupon->fill($data)->save();

        if (array_key_exists('branch_ids', $data)) {
            $this->syncBranches($coupon, $coupon->business, $data['branch_ids'] ?? []);
        }

        return response()->json([
            'message' => 'Bono actualizado.',
            'coupon'  => $coupon->fresh()->load('branches'),
        ]);
    }

    public function destroy(string $couponId): JsonResponse
    {
        $coupon = Coupon::findOrFail($couponId);
        $this->authorize('delete', $coupon);

        // Un bono publicado no se borra: se cancela. Borrarlo perderia el
        // historial de los cupones que ya reclamaron los usuarios.
        if (! $coupon->isDraft()) {
            return response()->json([
                'error' => 'Solo se puede eliminar un borrador. Use cancelar para retirar un bono publicado.',
            ], 422);
        }

        $coupon->delete();

        return response()->json(['message' => 'Borrador eliminado.']);
    }

    // -----------------------------------------------------------------
    // Transiciones
    // -----------------------------------------------------------------

    public function publish(string $couponId): JsonResponse
    {
        $coupon = Coupon::findOrFail($couponId);
        $this->authorize('update', $coupon);

        try {
            $coupon = $this->coupons->publish($coupon);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => $coupon->status === Coupon::STATUS_SCHEDULED
                ? 'Bono programado. Se activará en la fecha de inicio.'
                : 'Bono publicado.',
            'coupon' => $coupon,
            'quota'  => $this->quotaPayload($coupon->business),
        ]);
    }

    public function pause(string $couponId): JsonResponse
    {
        return $this->transition($couponId, fn (Coupon $c) => $this->coupons->pause($c), 'Bono pausado.');
    }

    public function resume(string $couponId): JsonResponse
    {
        return $this->transition($couponId, fn (Coupon $c) => $this->coupons->resume($c), 'Bono reanudado.');
    }

    public function cancel(string $couponId): JsonResponse
    {
        return $this->transition(
            $couponId,
            fn (Coupon $c) => $this->coupons->cancel($c),
            'Bono cancelado. Los cupones ya reclamados siguen siendo válidos.'
        );
    }

    // -----------------------------------------------------------------
    // Metricas
    // -----------------------------------------------------------------

    public function stats(string $couponId): JsonResponse
    {
        $coupon = Coupon::findOrFail($couponId);
        $this->authorize('view', $coupon);

        $byStatus = CouponClaim::where('coupon_id', $coupon->coupon_id)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $claimed  = (int) $coupon->claimed_count;
        $redeemed = (int) ($byStatus[CouponClaim::STATUS_REDEEMED] ?? 0);

        return response()->json([
            'coupon_id'      => $coupon->coupon_id,
            'title'          => $coupon->title,
            'status'         => $coupon->status,
            'stock'          => $coupon->total_stock,
            'remaining'      => $coupon->remainingStock(),
            'claimed'        => $claimed,
            'redeemed'       => $redeemed,
            'pending'        => (int) ($byStatus[CouponClaim::STATUS_CLAIMED] ?? 0),
            'expired'        => (int) ($byStatus[CouponClaim::STATUS_EXPIRED] ?? 0),
            'returned'       => (int) ($byStatus[CouponClaim::STATUS_RETURNED] ?? 0),
            // La conversion es la metrica que sostiene la venta del plan: de
            // cada cien personas que tomaron el bono, cuantas fueron al local.
            'conversion_rate' => $claimed > 0 ? round($redeemed / $claimed * 100, 2) : 0,
            'ends_at'        => $coupon->effectiveEndsAt(),
        ]);
    }

    public function quota(string $businessId): JsonResponse
    {
        $business = Business::findOrFail($businessId);
        $this->authorize('manageContent', $business);

        return response()->json($this->quotaPayload($business));
    }

    // -----------------------------------------------------------------
    // Apoyo
    // -----------------------------------------------------------------

    private function transition(string $couponId, callable $action, string $message): JsonResponse
    {
        $coupon = Coupon::findOrFail($couponId);
        $this->authorize('update', $coupon);

        try {
            $coupon = $action($coupon);
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json(['message' => $message, 'coupon' => $coupon]);
    }

    /**
     * @return array<string, mixed>
     */
    private function quotaPayload(Business $business): array
    {
        return [
            'max_per_month'    => $this->planLimits->maxActiveCoupons($business),
            'published'        => $this->coupons->publishedThisMonth($business),
            'remaining'        => $this->coupons->remainingQuota($business),
            'plan'             => $this->planLimits->planFor($business)?->code,
            'resets_at'        => now()->endOfMonth()->toDateString(),
        ];
    }

    private function syncBranches(Coupon $coupon, Business $business, array $branchIds): void
    {
        // Solo sedes del propio negocio: sin este filtro, un negocio podria
        // asociar su bono a la sede de otro pasando su identificador.
        $valid = $business->branches()
            ->whereIn('business_branches_id', $branchIds)
            ->pluck('business_branches_id')
            ->all();

        $coupon->branches()->sync($valid);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $required = $coupon === null ? 'required' : 'sometimes';

        return $request->validate([
            'type'          => [$required, Rule::in([Coupon::TYPE_FLASH, Coupon::TYPE_WELCOME, Coupon::TYPE_DISCOUNT])],
            'title'         => [$required, 'string', 'max:150'],
            'description'   => ['nullable', 'string', 'max:2000'],
            'terms'         => ['nullable', 'string', 'max:2000'],

            'discount_type'  => [$required, Rule::in(['percentage', 'fixed_amount', 'custom'])],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'],

            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after:starts_at'],

            'time_windows'          => ['nullable', 'array', 'max:14'],
            'time_windows.*.days'   => ['array'],
            'time_windows.*.days.*' => ['integer', 'between:1,7'],
            'time_windows.*.from'   => ['required_with:time_windows', 'date_format:H:i'],
            'time_windows.*.to'     => ['required_with:time_windows', 'date_format:H:i'],

            'total_stock'          => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'max_per_user'         => ['nullable', 'integer', 'min:1', 'max:100'],
            'claim_validity_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'is_cumulative'        => ['nullable', 'boolean'],

            'proximity_radius_km'    => ['nullable', 'integer', 'min:1', 'max:3'],
            'flash_duration_minutes' => ['nullable', 'integer', 'min:15', 'max:1440'],

            'city_id'                 => ['nullable', 'uuid', 'exists:cities,city_id'],
            'applies_to_all_branches' => ['nullable', 'boolean'],
            'branch_ids'              => ['nullable', 'array'],
            'branch_ids.*'            => ['uuid'],
        ]);
    }
}
