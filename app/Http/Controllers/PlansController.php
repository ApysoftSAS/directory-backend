<?php

namespace App\Http\Controllers;

use App\Models\Plans;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Traits\ApiResponse;
use Symfony\Component\HttpFoundation\JsonResponse;

class PlansController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los planes con sus detalles.
     */
public function index(): JsonResponse
{
    try {
        $plans = Plans::where('visible', true)
            ->with([
                'details' => function ($query) {
                    $query->select(
                        'plan_id',
                        'feature_name',
                        'description',
                        'status'
                    );
                },
                'discounts' => function ($query) {
                $query->where('active', true);
                }
            ])
            ->get();

        return $this->success('Lista de planes', $plans);
    } catch (\Exception $e) {
        return $this->serverError($e->getMessage());
    }
}


    /**
     * Mostrar un plan específico por UUID
     */
    public function show($plan_id): JsonResponse
    {
        try {
            $plan = Plans::with('details')->where('plan_id', $plan_id)->first();

            if (!$plan) {
                return $this->notFound('Plan no encontrado');
            }

            return $this->success('Plan encontrado', $plan);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Crear un nuevo plan
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'          => 'required|string|unique:plans,name',
            'price'         => 'required|numeric',
            'duration_days' => 'required|integer',
            'featured'      => 'boolean',
        ]);

        try {
            $plan = Plans::create([
                'plan_id'       => Str::uuid(),
                'name'          => $request->name,
                'price'         => $request->price,
                'duration_days' => $request->duration_days,
                'featured'      => $request->featured ?? false,
            ]);

            return $this->created('Plan creado correctamente', $plan);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Actualizar un plan existente
     */
    public function update(Request $request, $plan_id): JsonResponse
    {
        $plan = Plans::where('plan_id', $plan_id)->first();
        if (!$plan) {
            return $this->notFound('Plan no encontrado');
        }

        $request->validate([
            'name'          => 'sometimes|string|unique:plans,name,' . $plan_id . ',plan_id',
            'price'         => 'sometimes|numeric',
            'duration_days' => 'sometimes|integer',
            'featured'      => 'sometimes|boolean',
        ]);

        try {
            $plan->update($request->only(['name', 'price', 'duration_days', 'featured']));
            return $this->success('Plan actualizado correctamente', $plan);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Eliminar un plan y sus detalles
     */
    public function destroy($plan_id): JsonResponse
    {
        $plan = Plans::where('plan_id', $plan_id)->first();
        if (!$plan) {
            return $this->notFound('Plan no encontrado');
        }

        try {
            $plan->delete(); // Los detalles se eliminan si la FK tiene onDelete('cascade')
            return $this->success('Plan eliminado correctamente');
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

      /**
     * Listar todos los planes .
     */
public function indexAll(): JsonResponse
{
    try {
        $plans = Plans::where('status', true)
        ->select('plan_id', 'name')
        ->get();

        return $this->success('Lista de planes', $plans);
    } catch (\Exception $e) {
        return $this->serverError($e->getMessage());
    }
}
}
