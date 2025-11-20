<?php

namespace App\Http\Controllers;

use App\Models\CategoriesInteractions;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Validation\ValidationException;

class CategoriesInteractionsController extends Controller
{

    use ApiResponse;
    /**
     * Listar interacciones
     */
    public function index()
    {
    $data = CategoriesInteractions::with(['category' => function($query) {
                    $query->withCount('businesses'); }])
                ->orderBy('count', 'desc')
                ->take(8)
                ->get();

    
        return $this->success('Lista de interacciones obtenida.', $data);
    }

    /**
     * Mostrar una interacción
     */
    public function show($id)
    {
        $interaction = CategoriesInteractions::with('category')->find($id);

        if (! $interaction) {
            return $this->notFound('La interacción no existe.');
        }

        return $this->success('Interacción obtenida.', $interaction);
    }

    /**
     * Crear interacción
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'category_id' => 'required|uuid|exists:categories,category_id',
                'count'       => 'nullable|integer|min:0',
            ]);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        $interaction = CategoriesInteractions::create($validated);

        return $this->created('Interacción creada correctamente.', $interaction);
    }

    /**
     * Incrementar el contador
     */
    public function incrementCount($categoryId)
    {
        // Buscar interacción por la categoría
        $interaction = CategoriesInteractions::where('category_id', $categoryId)->first();

        if (! $interaction) {
            return $this->notFound('La interacción no existe para esta categoría.');
        }

        // Incrementar count
        $interaction->increment('count');

        return $this->success('Contador incrementado.', $interaction);
    }

    /**
     * Actualizar interacción
     */
    public function update(Request $request, $id)
    {
        $interaction = CategoriesInteractions::find($id);

        if (! $interaction) {
            return $this->notFound('La interacción no existe.');
        }

        try {
            $validated = $request->validate([
                'count' => 'nullable|integer|min:0',
            ]);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }

        $interaction->update($validated);

        return $this->success('Interacción actualizada.', $interaction);
    }

    /**
     * Eliminar interacción
     */
    public function destroy($id)
    {
        $interaction = CategoriesInteractions::find($id);

        if (! $interaction) {
            return $this->notFound('La interacción no existe.');
        }

        $interaction->delete();

        return $this->success('Interacción eliminada correctamente.');
    }
}
