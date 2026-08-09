<?php

namespace App\Http\Controllers;

use App\Models\PlanDetail;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Validator;

class PlanDetailController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los PlanDetails
     */
    public function index()
    {
        try {
            $planDetails = PlanDetail::with('plan')->get();
            return $this->success('Lista de detalles de planes', $planDetails);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar un PlanDetail específico
     */
    public function show($id)
    {
        try {
            $planDetail = PlanDetail::with('plan')->find($id);

            if (!$planDetail) {
                return $this->notFound('Detalle de plan no encontrado.');
            }

            return $this->success('Detalle de plan encontrado', $planDetail);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Crear un nuevo PlanDetail
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id'      => 'required|exists:plans,id',
            'feature_name' => 'required|string|max:255',
            'description'  => 'nullable|string',
            'status'       => 'boolean'
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        try {
            $planDetail = PlanDetail::create($request->all());
            return $this->created('Detalle de plan creado correctamente', $planDetail);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Actualizar un PlanDetail existente
     */
    public function update(Request $request, $id)
    {
        $planDetail = PlanDetail::find($id);

        if (!$planDetail) {
            return $this->notFound('Detalle de plan no encontrado.');
        }

        $validator = Validator::make($request->all(), [
            'plan_id'      => 'sometimes|exists:plans,id',
            'feature_name' => 'sometimes|string|max:255',
            'description'  => 'nullable|string',
            'status'       => 'boolean'
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        try {
            $planDetail->update($request->all());
            return $this->success('Detalle de plan actualizado correctamente', $planDetail);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar un PlanDetail
     */
    public function destroy($id)
    {
        $planDetail = PlanDetail::find($id);

        if (!$planDetail) {
            return $this->notFound('Detalle de plan no encontrado.');
        }

        try {
            $planDetail->delete();
            return $this->success('Detalle de plan eliminado correctamente');
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }
}
