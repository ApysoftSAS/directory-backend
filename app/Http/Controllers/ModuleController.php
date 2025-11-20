<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ModuleController extends Controller
{
    /**
     * Mostrar todos los módulos.
     */
    public function index()
    {
        $modules = Module::all();
        return response()->json($modules);
    }

    /**
     * Crear un nuevo módulo.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:100',
            'url' => 'nullable|string|max:255',
            'type' => 'required|string|max:50',
            'active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $module = Module::create($validator->validated());

        return response()->json([
            'message' => 'Módulo creado correctamente',
            'data' => $module,
        ], 201);
    }

    /**
     * Mostrar un módulo específico.
     */
    public function show($id)
    {
        $module = Module::find($id);

        if (!$module) {
            return response()->json(['message' => 'Módulo no encontrado'], 404);
        }

        return response()->json($module);
    }

    /**
     * Actualizar un módulo existente.
     */
    public function update(Request $request, $id)
    {
        $module = Module::find($id);

        if (!$module) {
            return response()->json(['message' => 'Módulo no encontrado'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:100',
            'url' => 'nullable|string|max:255',
            'type' => 'sometimes|string|max:50',
            'active' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors(),
            ], 422);
        }

        $module->update($validator->validated());

        return response()->json([
            'message' => 'Módulo actualizado correctamente',
            'data' => $module,
        ]);
    }

    /**
     * Eliminar un módulo.
     */
    public function destroy($id)
    {
        $module = Module::find($id);

        if (!$module) {
            return response()->json(['message' => 'Módulo no encontrado'], 404);
        }

        $module->delete();

        return response()->json(['message' => 'Módulo eliminado correctamente']);
    }
}
