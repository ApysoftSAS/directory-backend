<?php

namespace App\Http\Controllers;

use App\Models\BusinessBranches;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class BusinessBranchesController extends Controller
{
    use ApiResponse;

    /**
     * Listar todas las sucursales
     */
    public function index()
    {
        $branches = BusinessBranches::all();
        return $this->success('Listado obtenido correctamente.', $branches);
    }

    /**
     * Crear una nueva sucursal
     */
    public function store(Request $request)
    {
        try {
            $validated = $this->validateData($request);

            $branch = BusinessBranches::create($validated);

            return $this->created('Sucursal creada correctamente.', $branch);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar una sucursal
     */
    public function show($id)
    {
        $branch = BusinessBranches::find($id);

        if (!$branch) {
            return $this->notFound('La sucursal no existe.');
        }

        return $this->success('Sucursal encontrada.', $branch);
    }
    
        /**
     * Obtener sucursales por business_id
     */
    public function getByBusinessId($businessId)
    {
            Log::info('getByBusinessId ejecutado', [
        'business_id' => $businessId,
        'timestamp' => now()->toDateTimeString()
    ]);
        $branches = BusinessBranches::with([
                'categoryRelation',
                'city',
                'country',
                'verifiedReviews'
            ])
        -> where('business_id', $businessId)->get();

        return response()->json([
            'success' => true,
            'data' => $branches
        ]);
    }

    /**
     * Actualizar una sucursal
     */
    public function update(Request $request, $id)
    {
        $branch = BusinessBranches::find($id);

        if (!$branch) {
            return $this->notFound('La sucursal no existe.');
        }

        try {
            $validated = $this->validateData($request, isUpdate: true);

            $branch->update($validated);

            return $this->success('Sucursal actualizada correctamente.', $branch);
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar una sucursal
     */
    public function destroy($id)
    {
        $branch = BusinessBranches::find($id);

        if (!$branch) {
            return $this->notFound('La sucursal no existe.');
        }

        $branch->delete();

        return $this->success('Sucursal eliminada correctamente.');
    }

    /**
     * Validación reutilizable para store/update
     */
    private function validateData(Request $request, $isUpdate = false)
    {
        return $request->validate([
            'business_id'  => $isUpdate ? 'sometimes|uuid' : 'required|uuid',
            'address'      => $isUpdate ? 'sometimes|string' : 'required|string',
            'city_id'      => $isUpdate ? 'sometimes|uuid' : 'required|uuid',
            'country_id'   => $isUpdate ? 'sometimes|uuid' : 'required|uuid',

            'phone1'       => 'nullable|string',
            'phone2'       => 'nullable|string',
            'whatsapp'     => 'nullable|string',
            'email'        => 'nullable|email',

            'images'       => 'nullable|array',
            'schedule'     => 'nullable|array',
            'social_media' => 'nullable|array',

            'lat'          => 'nullable|numeric',
            'lng'          => 'nullable|numeric',
            'status'       => 'nullable|integer|in:0,1',
        ]);
    }
}
