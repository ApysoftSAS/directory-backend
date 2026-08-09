<?php

namespace App\Http\Controllers;

use App\Models\BusinessSubscriptions;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;
use App\Models\BusinessBranches;
use App\Models\Business;
use App\Models\Tags;
use Illuminate\Support\Facades\Cache;

class BusinessSubscriptionsController extends Controller
{
    use ApiResponse;

    /**
     * 📌 Listar todas las suscripciones
     */
    public function index(): JsonResponse
    {
        try {
            $subscriptions = BusinessSubscriptions::with([
                'business',
                'business.city',
                'business.country',
                'business.categoryRelation',
                'plan'
            ])->orderBy('starts_at', 'desc')->get();

            return $this->success(
                'Lista de suscripciones obtenida correctamente.',
                $subscriptions
            );
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Crear una suscripción
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'business_id' => 'required|uuid|exists:businesses,business_id',
                'plan_id'     => 'required|uuid|exists:plans,plan_id',
                'starts_at'   => 'required|date',
                'ends_at'     => 'required|date|after:starts_at',
                'active'      => 'boolean'
            ]);

            $validated['subscription_id'] = Str::uuid();
            $validated['active'] = $validated['active'] ?? true;

            $subscription = BusinessSubscriptions::create($validated);

            return $this->created(
                'Suscripción creada correctamente.',
                $subscription
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Mostrar una suscripción por ID
     */
    public function show(string $subscription_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::with([
                'business',
                'plan'
            ])->findOrFail($subscription_id);

            return $this->success(
                'Suscripción obtenida correctamente.',
                $subscription
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Suscripción no encontrada.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Actualizar una suscripción
     */
    public function update(Request $request, string $subscription_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::findOrFail($subscription_id);

            $validated = $request->validate([
                'plan_id'   => 'sometimes|uuid|exists:plans,plan_id',
                'starts_at' => 'sometimes|date',
                'ends_at'   => 'sometimes|date|after:starts_at',
                'active'    => 'boolean'
            ]);

            $subscription->update($validated);

            return $this->success(
                'Suscripción actualizada correctamente.',
                $subscription
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Suscripción no encontrada.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Eliminar una suscripción
     */
    public function destroy(string $subscription_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::findOrFail($subscription_id);
            $subscription->delete();

            return $this->success(
                'Suscripción eliminada correctamente.',
                null
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Suscripción no encontrada.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Obtener suscripción activa por negocio
     */
    public function activeByBusiness(string $business_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::with('plan')
                ->where('business_id', $business_id)
                ->where('active', true)
                ->whereDate('ends_at', '>=', Carbon::now())
                ->orderBy('ends_at', 'desc')
                ->first();

            if (!$subscription) {
                return $this->notFound(
                    'El negocio no tiene una suscripción activa.'
                );
            }

            return $this->success(
                'Suscripción activa obtenida correctamente.',
                $subscription
            );
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Desactivar suscripción manualmente
     */
    public function deactivate(string $subscription_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::findOrFail($subscription_id);

            $subscription->update([
                'active'  => false,
                'ends_at' => Carbon::now()
            ]);

            return $this->success(
                'Suscripción desactivada correctamente.',
                $subscription
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Suscripción no encontrada.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * 📌 Renovar suscripción
     */
    public function renew(Request $request, string $subscription_id): JsonResponse
    {
        try {
            $subscription = BusinessSubscriptions::findOrFail($subscription_id);

            $validated = $request->validate([
                'ends_at' => 'required|date|after:today'
            ]);

            $subscription->update([
                'ends_at' => Carbon::parse($validated['ends_at']),
                'active'  => true
            ]);

            return $this->success(
                'Suscripción renovada correctamente.',
                $subscription
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Suscripción no encontrada.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    public function premiumStats(Request $request): JsonResponse
    {
        try {
            $plan_id = $request->input('idPlan');

            $totalHistorico = Business::distinct('business_id')
                ->count('business_id');

            $activos = BusinessSubscriptions::where('active', true)
                ->where('plan_id', $plan_id)    
                ->whereDate('ends_at', '>=', now())
                ->distinct('business_id')
                ->count('business_id');

            $multisede = BusinessBranches::select('business_id')
                ->groupBy('business_id')
                ->havingRaw('COUNT(*) > 1')
                ->count();

            return $this->success(
                'Estadísticas de negocios premium obtenidas correctamente.',
                [
                    'total_historico' => $totalHistorico,
                    'activos'         => $activos,
                    'negocios_multisede' => $multisede,

                ]
            );
        } catch (\Throwable $e) {
            return $this->serverError('Error al obtener estadísticas premium.');
        }
    }
   
   public function paginatedPremium(Request $request): JsonResponse
{
    try {
        /* =====================
           VALIDACIONES
        ===================== */
        if (!$request->filled('plan')) {
            return $this->validationError([
                'plan_id' => ['El plan_id es obligatorio.']
            ]);
        }


        $allowedStatus = ['pending', 'approved', 'rejected'];

        if ($request->filled('status') && !in_array($request->status, $allowedStatus)) {
            return $this->validationError([
                'status' => ['El estado proporcionado no es válido.']
            ]);
        }

        /* =====================
           PAGINACIÓN
        ===================== */

        $perPage = $request->integer('perPage', 10);

        /* =====================
           CONSULTA BASE
        ===================== */

        $query = Business::query()
            ->with([
                'categoryRelation',
                'city',
                'country',
                'verifiedReviews',
                'latestSubscription'
            ])
            ->withCount('branches') // 👈 ESTO ES LO IMPORTANTE

            // 👇 SOLO BUSINESS QUE TENGAN ESE PLAN
            ->whereHas('businessSubscription', function ($q) use ($request) {
                $q->where('plan_id', $request->plan);
            });

        /* =====================
           FILTROS DINÁMICOS
        ===================== */

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->filled('country')) {
            $query->where('country_id', $request->country);
        }

        if ($request->filled('city')) {
            $query->where('city_id', $request->city);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->where(
                'created_at',
                '>=',
                Carbon::parse($request->date_from)->startOfDay()
            );
        }

        if ($request->filled('date_to')) {
            $query->where(
                'created_at',
                '<=',
                Carbon::parse($request->date_to)->endOfDay()
            );
        }

        /* =====================
           ORDEN + PAGINACIÓN
        ===================== */

        $businesses = $query
            ->orderBy('name', 'asc')
            ->paginate($perPage);

        /* =====================
           PROCESO DE TAGS
        ===================== */

        if ($businesses->isNotEmpty()) {
            $allTagIds = $businesses
                ->pluck('tags')
                ->flatten()
                ->unique()
                ->values();

            if ($allTagIds->isNotEmpty()) {
                $tags = Tags::whereIn('tag_id', $allTagIds)
                    ->get()
                    ->keyBy('tag_id');

                foreach ($businesses as $business) {
                    $business->tags = collect($business->tags)
                        ->map(fn ($id) => $tags[$id] ?? null)
                        ->filter()
                        ->values();
                }
            }
        }

        /* =====================
           RESPUESTA
        ===================== */

        return $this->success(
            'Lista paginada obtenida correctamente.',
            $businesses
        );

    } catch (\Throwable $e) {
        \Log::error('premiumStats error', [
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
            'file'    => $e->getFile(),
        ]);

        return $this->serverError('Error interno, consulte logs.');
    }
}



}
