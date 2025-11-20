<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class CategoryController extends Controller
{
    use ApiResponse;

    /**
     * 🟩 Listar todas las categorías
     */
    public function index()
    {
        $categories = Category::all();

        return $this->success('Listado de categorías obtenido correctamente.', $categories);
    }

    public function indexAndBusinesses()
    {
        $categories = Category::withCount('businesses')->orderBy('name', 'asc') 
                        ->get();;

        return $this->success(
            'Listado de categorías obtenido correctamente.',
            $categories
        ); 
    }

    /**
     * 🟦 Crear una nueva categoría
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'   => 'required|string|max:255',
            'icon'   => 'required|string|max:255',
            'status' => 'required|integer',
        ]);

        $category = Category::create($validated);

        return $this->created('Categoría creada exitosamente.', $category);
    }

    /**
     * 🟨 Mostrar una categoría por su UUID
     */
    public function show($id)
    {
        $category = Category::where('category_id', $id)->first();

        if (!$category) {
            return $this->notFound('Categoría no encontrada.');
        }

        return $this->success('Categoría obtenida correctamente.', $category);
    }

    /**
     * 🟧 Actualizar una categoría
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name'   => 'sometimes|required|string|max:255',
            'icon'   => 'required|string|max:255',
            'status' => 'required|integer',
        ]);

        $category = Category::where('category_id', $id)->first();

        if (!$category) {
            return $this->notFound('Categoría no encontrada.');
        }

        $category->update($validated);

        return $this->success('Categoría actualizada correctamente.', $category);
    }

    /**
     * 🟥 Eliminar una categoría
     */
    public function destroy($id)
    {
        $category = Category::where('category_id', $id)->first();

        if (!$category) {
            return $this->notFound('Categoría no encontrada.');
        }

        $category->delete();

        return $this->success('Categoría eliminada correctamente.', null);
    }
}
