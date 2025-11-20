<?php

namespace App\Http\Controllers;

use App\Models\Popup;
use Illuminate\Http\Request;

class PopupController extends Controller
{
    /**
     * Listar todos los popups
     */
    public function index()
    {
        return response()->json(Popup::all());
    }

    /**
     * Crear un nuevo popup
     */
    public function store(Request $request)
    {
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

        return response()->json($popup, 201);
    }

    /**
     * Mostrar un popup específico
     */
    public function show(Popup $popup)
    {
        return response()->json($popup);
    }

    /**
     * Actualizar un popup
     */
    public function update(Request $request, Popup $popup)
    {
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

        return response()->json($popup);
    }

    /**
     * Eliminar un popup
     */
    public function destroy(Popup $popup)
    {
        $popup->delete();
        return response()->json(null, 204);
    }
}
