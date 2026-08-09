<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Tags;
use App\Models\Category;

use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use App\Models\BusinessRegistration;
use App\Models\BusinessSubscriptions;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class BusinessController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar todos los negocios
     */
    public function index(): JsonResponse
    {
        try {
            $businesses = Business::with([
                'categoryRelation',
                'city',
                'country',
            ])->get();
            foreach ($businesses as $business) {
                if ($business->tags) {
                    $tagIds = $business->tags;
                    $tags = Tags::whereIn('tag_id', $tagIds)->get();
                    $business->tags = $tags;
                }
            }
            return $this->success('Lista de negocios obtenida correctamente.', $businesses);
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    public function paginated(): JsonResponse
    {
        try {
            /* =====================
           VALIDACIONES
        ===================== */

            $allowedStatus = ['pending', 'approved', 'rejected'];

            if (request()->filled('status') && !in_array(request('status'), $allowedStatus)) {
                return $this->validationError([
                    'status' => ['El estado proporcionado no es válido.']
                ]);
            }

            /* =====================
           PAGINACIÓN
        ===================== */

            $perPage = request()->integer('per_page', 10);

            /* =====================
           CONSULTA BASE
        ===================== */

            $query = Business::with([
                'categoryRelation',
                'city',
                'country',
                'verifiedReviews',
                'latestSubscription'
            ]);

            /* =====================
           FILTROS DINÁMICOS
        ===================== */

            // 🔍 Búsqueda por nombre
            if (request()->filled('search')) {
                $query->where('name', 'like', '%' . request('search') . '%');
            }

            // 📂 Categoría
            if (request()->filled('category')) {
                $query->where('category_id', request('category'));
            }

            // 🌎 País
            if (request()->filled('country')) {
                $query->where('country_id', request('country'));
            }

            // 🏙 Ciudad
            if (request()->filled('city')) {
                $query->where('city_id', request('city'));
            }

            // 🔄 Estado
            if (request()->filled('status')) {
                $query->where('status', request('status'));
            }

            // 📅 Fecha desde
            if (request()->filled('date_from')) {
                $query->where(
                    'created_at',
                    '>=',
                    Carbon::parse(request('date_from'))->startOfDay()
                );
            }

            // 📅 Fecha hasta
            if (request()->filled('date_to')) {
                $query->where(
                    'created_at',
                    '<=',
                    Carbon::parse(request('date_to'))->endOfDay()
                );
            }

            /* =====================
           ORDEN
        ===================== */

            $query->orderBy('name', 'asc');

            /* =====================
           LOG SQL
        ===================== */
            /* =====================
           PAGINAR
        ===================== */

            $businesses = $query->paginate($perPage);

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
                            ->map(fn($id) => $tags[$id] ?? null)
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
            return $this->serverError('Error interno, consulte logs.');
        }
    }


    /**
     * Crear un nuevo negocio
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'category_id' => 'nullable|exists:categories,category_id',
                'category' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'address' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'country' => 'nullable|string|max:255',
                'phone1' => 'nullable|string|max:50',
                'phone2' => 'nullable|string|max:50',
                'whatsapp' => 'nullable|string|max:50',
                'email' => 'nullable|email|max:255',
                'website' => 'nullable|string|max:255',
                'logo' => 'nullable|string|max:255',
                'images' => 'nullable|array',
                'status' => 'nullable|string|max:50',
                'schedule' => 'nullable|string|max:255',
                'social_media' => 'nullable|array',
                'locations' => 'nullable|array',
            ]);

            $business = Business::create($validated);

            return $this->created('Negocio creado correctamente.', $business);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar un negocio específico por UUID
     */
    public function show(string $business_id): JsonResponse
    {
        Log::info('getByBusinessId called with businessId: ' . $business_id);

        try {
            $business = Business::with(
                'categoryRelation',
                'city',
                'country',
                'verifiedReviews',
                'businessBranches',
                'businessBranches.city',
                'businessBranches.country',
            )->findOrFail($business_id);
            return $this->success('Negocio obtenido correctamente.', $business);
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Negocio no encontrado.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Actualizar un negocio por UUID
     */
    public function update(Request $request, string $business_id): JsonResponse
    {
        try {
            $business = Business::findOrFail($business_id);

            $validated = $request->validate([
                'name' => 'sometimes|required|string|max:255',
                'category_id' => 'nullable|exists:categories,category_id',
                'category' => 'nullable|string|max:255',
                'description' => 'nullable|string',
                'address' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:255',
                'country' => 'nullable|string|max:255',
                'phone1' => 'nullable|string|max:50',
                'phone2' => 'nullable|string|max:50',
                'whatsapp' => 'nullable|string|max:50',
                'email' => 'nullable|email|max:255',
                'website' => 'nullable|string|max:255',
                'logo' => 'nullable|string|max:255',
                'images' => 'nullable|array',
                'status' => 'nullable|string|max:50',
                'schedule' => 'nullable|string|max:255',
                'social_media' => 'nullable|array',
                'locations' => 'nullable|array',
            ]);

            $business->update($validated);

            return $this->success('Negocio actualizado correctamente.', $business);
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Negocio no encontrado.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar un negocio por UUID
     */
    public function destroy(string $business_id): JsonResponse
    {
        try {
            $business = Business::findOrFail($business_id);
            $business->delete();

            return $this->success('Negocio eliminado correctamente.', null);
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Negocio no encontrado.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    public function indexTags($tagId): JsonResponse
    {
        try {
            // Validación básica
            if (!is_string($tagId) || strlen($tagId) < 10) {
                return $this->badRequest('El tag proporcionado no es válido.');
            }

            // Log para debug
            \Log::info("Buscando negocios por tag", ['tagId' => $tagId]);

            // Consulta con relaciones necesarias
            $businesses = Business::with(['categoryRelation', 'city', 'country'])
                ->whereJsonContains('tags', $tagId)
                ->orderBy('name', 'asc')
                ->limit(9)
                ->get();

            // Si no hay negocios
            if ($businesses->isEmpty()) {
                return $this->success('No se encontraron negocios con este tag.', []);
            }

            // Obtener todos los tags involucrados
            $tagIds = $businesses->pluck('tags')->flatten()->unique()->values();

            // Cargar info de los tags
            $tags = Tags::whereIn('tag_id', $tagIds)->get()->keyBy('tag_id');

            // Mapear tags al negocio
            foreach ($businesses as $business) {
                $business->tags = collect($business->tags)
                    ->map(fn($id) => $tags[$id] ?? null)
                    ->filter()
                    ->values();
            }

            return $this->success('Listado de negocios obtenido correctamente.', $businesses);
        } catch (\Throwable $e) {
            \Log::error("Error en indexTags(): " . $e->getMessage(), [
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return $this->serverError("Ha ocurrido un error interno.");
        }
    }

    public function reportOverview(): JsonResponse
    {
        try {
            // ✅ CONTADORES
            $totalNegocios = Business::count();
            $pendientes    = BusinessRegistration::where('status', 'pending')->count();
            $aprobados     = Business::where('status', 'approved')->count();
$premium = BusinessSubscriptions::where('active', 1)->count();
            $categorias    = Category::count();

            // ✅ ACTIVIDAD RECIENTE (últimos 5)
            $actividadReciente = Business::with(['city'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($business) {
                    return [
                        'business_id' => $business->business_id,
                        'name'        => $business->name,
                        'city'        => $business->city?->name,
                        'status'      => $business->status,
                        'initial'     => strtoupper(substr($business->name, 0, 1)),
                        'created_at'  => $business->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            // ✅ NEGOCIOS POR CATEGORÍA (PARA EL GRÁFICO)
            $negociosPorCategoria = Category::withCount('businesses')
                ->get()
                ->map(function ($category) {
                    return [
                        'category_id' => $category->category_id,
                        'name'        => $category->name,
                        'total'       => $category->businesses_count
                    ];
                });



            return $this->success('Balance del dashboard obtenido correctamente.', [
                // ✅ TARJETAS
                'total_negocios' => $totalNegocios + $pendientes,
                'pendientes'     => $pendientes,
                'aprobados'      => $aprobados,
                'premium'        => $premium,
                'categorias'     => $categorias,
                

                // ✅ ACTIVIDAD
                'actividad_reciente' => $actividadReciente,

                // ✅ GRÁFICO
                'negocios_por_categoria' => $negociosPorCategoria
            ]);
        } catch (\Exception $e) {
            return $this->serverError('Error al cargar el dashboard.');
        }
    }

    public function standOut(string $id): JsonResponse
    {
        try {
            $business = Business::findOrFail($id);

            $business->featured = !$business->featured;
            $business->save();

            return $this->success(
                $business->featured
                    ? 'Negocio destacado correctamente.'
                    : 'Negocio removido de destacados.',
                $business
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Negocio no encontrado.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    public function premium(string $id): JsonResponse
    {
        try {
            $business = Business::findOrFail($id);

            $business->premium = !$business->premium;
            $business->save();

            return $this->success(
                $business->premium
                    ? 'Negocio marcado como premium correctamente.'
                    : 'Negocio removido de premium.',
                $business
            );
        } catch (ModelNotFoundException $e) {
            return $this->notFound('Negocio no encontrado.');
        } catch (Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }


    public function reject(string $id): JsonResponse
    {
        $registration = Business::find($id);
        if (!$registration) {
            return $this->notFound('Negocio no encontrado.');
        }
        try {
            DB::transaction(function () use ($registration) {
                $registration->update([
                    'status' => 'rejected'
                ]);
                $registration->delete();
            });
            return $this->success('Negocio rechazado correctamente.');
        } catch (\Throwable $e) {
            return $this->serverError('Error al rechazar el negocio.');
        }
    }
}
