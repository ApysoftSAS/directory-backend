<?php

namespace App\Http\Controllers;

use App\Models\Tags;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;

class TagsController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los tags.
     */
    public function index()
    {
        try {
            $tags = Tags::orderBy('name', 'asc')->get();
            return $this->success('Listado de tags obtenido correctamente.', $tags);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar un tag específico.
     */
    public function show($id)
    {
        $tag = Tags::find($id);

        if (!$tag) {
            return $this->notFound('Tag no encontrado.');
        }

        return $this->success('Tag obtenido correctamente.', $tag);
    }

    /**
     * Crear un nuevo tag.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:tags,slug',
            'type' => 'nullable|string|max:255',
            'status' => 'boolean'
        ]);

        try {
            $tag = Tags::create($validated);
            return $this->created('Tag creado correctamente.', $tag);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Actualizar un tag existente.
     */
    public function update(Request $request, $id)
    {
        $tag = Tags::find($id);

        if (!$tag) {
            return $this->notFound('Tag no encontrado.');
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:tags,slug,' . $id . ',tag_id',
            'type' => 'nullable|string|max:255',
            'status' => 'boolean'
        ]);

        try {
            $tag->update($validated);
            return $this->success('Tag actualizado correctamente.', $tag);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar un tag.
     */
    public function destroy($id)
    {
        $tag = Tags::find($id);

        if (!$tag) {
            return $this->notFound('Tag no encontrado.');
        }

        try {
            $tag->delete();
            return $this->success('Tag eliminado correctamente.');
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }
}
