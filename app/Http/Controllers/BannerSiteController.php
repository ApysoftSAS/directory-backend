<?php

namespace App\Http\Controllers;

use App\Models\BannerSite;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BannerSiteController extends Controller
{
    use ApiResponse;

    /**
     * Mostrar todos los BannerSite.
     */
    public function index()
    {
        return $this->success('Lista de banners obtenida correctamente.', BannerSite::all());
    }

    /**
     * Crear un nuevo BannerSite.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'url' => 'nullable|string',
                'businessName' => 'required|string',
                'title' => 'required|string',
                'description' => 'nullable|string',
                'imageUrl' => 'nullable|string',
                'link' => 'nullable|string',
                'type' => 'nullable|string',
                'active' => 'boolean',
                'startDate' => 'nullable|date',
                'endDate' => 'nullable|date',
                'priority' => 'integer',
                'tag' => 'nullable|string',
                'location' => 'nullable|array',
            ]);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        // Ajusta esto al nombre correcto en tu base de datos
        $validated['banner_sites_id'] = Str::uuid();

        $banner = BannerSite::create($validated);

        return $this->created('Banner creado correctamente.', $banner);
    }

    /**
     * Mostrar un BannerSite por ID.
     */
    public function show($id)
    {
        $banner = BannerSite::find($id);

        if (!$banner) {
            return $this->notFound('El banner no existe.');
        }

        return $this->success('Banner obtenido correctamente.', $banner);
    }

    /**
     * Actualizar un BannerSite.
     */
    public function update(Request $request, $id)
    {
        $banner = BannerSite::find($id);

        if (!$banner) {
            return $this->notFound('El banner no existe.');
        }

        try {
            $validated = $request->validate([
                'url' => 'nullable|string',
                'businessName' => 'nullable|string',
                'title' => 'nullable|string',
                'description' => 'nullable|string',
                'imageUrl' => 'nullable|string',
                'link' => 'nullable|string',
                'type' => 'nullable|string',
                'active' => 'boolean',
                'startDate' => 'nullable|date',
                'endDate' => 'nullable|date',
                'priority' => 'integer',
                'tag' => 'nullable|string',
                'location' => 'nullable|array',
            ]);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        $banner->update($validated);

        return $this->success('Banner actualizado correctamente.', $banner);
    }

    /**
     * Eliminar un BannerSite.
     */
    public function destroy($id)
    {
        $banner = BannerSite::find($id);

        if (!$banner) {
            return $this->notFound('El banner no existe.');
        }

        $banner->delete();

        return $this->success('Banner eliminado correctamente.');
    }

    /**
     * Obtener banners filtrados por location.
     * Ejemplo: GET /api/banners/location/home
     */
    public function getByLocation($location)
    {
        $banners = BannerSite::whereJsonContains('location', $location)
            ->where('active', true)
            ->orderBy('priority', 'desc')
            ->get();

        return $this->success("Banners filtrados por ubicación: $location", $banners);
    }
}
