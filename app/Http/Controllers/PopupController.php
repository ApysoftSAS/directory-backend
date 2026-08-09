<?php

namespace App\Http\Controllers;

use App\Models\Popup;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class PopupController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los popups
     */
    public function index()
    {
        try {
            $popups = Popup::all();
            return $this->success('Lista de popups obtenida correctamente.', $popups);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Crear un nuevo popup
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'image' => 'nullable|string|max:255',
                'link' => 'nullable|string|max:255',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'frequency' => 'nullable|integer|min:1',
                'active' => 'boolean',
            ]);

            $popup = Popup::create($validated);

            return $this->created('Popup creado correctamente.', $popup);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar un popup específico
     */
    public function show(Popup $popup)
    {
        try {
            return $this->success('Popup obtenido correctamente.', $popup);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Actualizar un popup
     */
    public function update(Request $request, Popup $popup)
    {
        try {
            $validated = $request->validate([
                'title' => 'sometimes|required|string|max:255',
                'image' => 'nullable|string|max:255',
                'link' => 'nullable|string|max:255',
                'start_date' => 'nullable|date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'frequency' => 'nullable|integer|min:1',
                'active' => 'boolean',
            ]);

            $popup->update($validated);

            return $this->success('Popup actualizado correctamente.', $popup);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar un popup
     */
    public function destroy(Popup $popup)
    {
        try {
            $popup->delete();
            return $this->success('Popup eliminado correctamente.');
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }
}
