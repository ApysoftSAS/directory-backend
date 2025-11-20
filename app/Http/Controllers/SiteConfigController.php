<?php

namespace App\Http\Controllers;

use App\Models\SiteConfig;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class SiteConfigController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los registros.
     */
    public function index()
    {
        $configs = SiteConfig::all();
        return $this->success('Lista de configuraciones.', $configs);
    }

    /**
     * Crear un nuevo registro.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name'              => 'required|string|max:255',
                'logo'              => 'nullable|string',
                'primary_color'     => 'nullable|string|max:20',
                'secondary_color'   => 'nullable|string|max:20',
                'accent_color'      => 'nullable|string|max:20',
                'background_color'  => 'nullable|string|max:20',
                'text_color'        => 'nullable|string|max:20',
                'whatsapp_number'   => 'nullable|string|max:30',
                'active'            => 'boolean',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        }

        $config = SiteConfig::create($validated);

        return $this->created('Configuración creada correctamente.', $config);
    }

    /**
     * Mostrar una configuración por ID.
     */
    public function show($id)
    {
        $config = SiteConfig::find($id);

        if (!$config) {
            return $this->notFound('La configuración no existe.');
        }

        return $this->success('Configuración encontrada.', $config);
    }

    /**
     * Actualizar configuración.
     */
    public function update(Request $request, $id)
    {
        $config = SiteConfig::find($id);

        if (!$config) {
            return $this->notFound('La configuración no existe.');
        }

        try {
            $validated = $request->validate([
                'name'              => 'sometimes|string|max:255',
                'logo'              => 'nullable|string',
                'primary_color'     => 'nullable|string|max:20',
                'secondary_color'   => 'nullable|string|max:20',
                'accent_color'      => 'nullable|string|max:20',
                'background_color'  => 'nullable|string|max:20',
                'text_color'        => 'nullable|string|max:20',
                'whatsapp_number'   => 'nullable|string|max:30',
                'active'            => 'boolean',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        }

        $config->update($validated);

        return $this->success('Configuración actualizada.', $config);
    }

    /**
     * Eliminar configuración.
     */
    public function destroy($id)
    {
        $config = SiteConfig::find($id);

        if (!$config) {
            return $this->notFound('La configuración no existe.');
        }

        $config->delete();

        return $this->success('Configuración eliminada.');
    }

    /**
     * Obtener la configuración activa (active = true)
     */
    public function getActive()
    {
        $config = SiteConfig::where('active', true)->first();

        if (!$config) {
            return $this->notFound('No existe configuración activa.');
        }

        return $this->success('Configuración activa encontrada.', $config);
    }
}
