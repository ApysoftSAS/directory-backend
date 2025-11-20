<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Tags;

use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Exception;

class BusinessController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar todos los negocios
     */
    public function index()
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

    public function paginated()
    {
        try {
            // Obtener filtros con valores por defecto
            $filters = request()->only(['search', 'category', 'country', 'city', 'per_page']);
            $perPage = $filters['per_page'] ?? 10;

            // Log de entrada
            \Log::info('Método paginated ejecutado con filtros', $filters);

            // Consulta base con relaciones
            $query = Business::with(['categoryRelation', 'city', 'country']);

            // Aplicación de filtros dinámicos ↓↓↓
            $query->when($filters['search'] ?? null, function ($q, $search) {
                $q->where('name', 'like', "%{$search}%");
            });

            $query->when($filters['category'] ?? null, function ($q, $category) {
                $q->where('category_id', $category); // No hace falta whereHas
            });

            $query->when($filters['country'] ?? null, function ($q, $country) {
                $q->where('country_id', $country);
            });

            $query->when($filters['city'] ?? null, function ($q, $city) {
                $q->where('city_id', $city);
            });

            // Log de SQL
            \Log::info(
                'Consulta de negocios antes de paginar: ' . $query->toSql(),
                $query->getBindings()
            );
            $query->orderBy('name', 'asc');
            // Paginación
            $businesses = $query->paginate($perPage);

            // Procesar tags solo para resultados actuales
            if ($businesses->isNotEmpty()) {
                $allTagIds = $businesses->pluck('tags')->flatten()->unique()->values();

                if ($allTagIds->isNotEmpty()) {
                    $tags = Tags::whereIn('tag_id', $allTagIds)->get()->keyBy('tag_id');

                    foreach ($businesses as $business) {
                        $business->tags = collect($business->tags)
                            ->map(fn($id) => $tags[$id] ?? null)
                            ->filter()
                            ->values();
                    }
                }
            }

            return $this->success('Lista paginada obtenida correctamente.', $businesses);
        } catch (\Throwable $e) {
            \Log::error("Error en paginated(): " . $e->getMessage(), [
                'line' => $e->getLine(),
                'file' => $e->getFile(),
            ]);

            return $this->serverError("Error interno, consulte logs.");
        }
    }



    /**
     * Crear un nuevo negocio
     */
    public function store(Request $request)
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
                'featured' => 'boolean',
                'premium' => 'boolean',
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
    public function show(string $business_id)
    {
        try {
            $business = Business::with('categoryRelation')->findOrFail($business_id);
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
    public function update(Request $request, string $business_id)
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
                'featured' => 'boolean',
                'premium' => 'boolean',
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
    public function destroy(string $business_id)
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

public function indexTags($tagId)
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
                ->map(fn ($id) => $tags[$id] ?? null)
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

}
