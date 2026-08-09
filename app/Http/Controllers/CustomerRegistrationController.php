<?php

namespace App\Http\Controllers;

use App\Models\CustomerRegistration;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\City;
use App\Utils\AesUtil;
use Illuminate\Http\JsonResponse;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;


class CustomerRegistrationController extends Controller
{
    use ApiResponse;
    /**
     * Listar todos los registros
     */
    public function index()
    {
        return response()->json(CustomerRegistration::all(), 200);
    }

    /**
     * Guardar un registro nuevo
     */
    public function store(Request $request):JsonResponse
    {
        $request->validate([
            'data' => 'required|string',
            'iv'   => 'required|string',
        ]);

        $aesUtil = new AesUtil();
        $payload = $aesUtil->decryptPayload(
            $request->input('data'),
            $request->input('iv')
        );

        if (!$payload) {
            return $this->badRequest('No se pudo descifrar la información.');
        }
        Log::info('Datos validados:', $payload);

        try {
            $validated = validator($payload, [
                'name'         => 'required|string|max:255',
                'email'        => 'required|email|max:255|unique:customer_registrations,email',
                'phone'        => 'required|string|max:20',
                'country'      => 'required|uuid|exists:countries,country_id',
                'cities'       => 'required|array|min:1',
                'cities.*'     => 'required|uuid|exists:cities,city_id',
                'categories'   => 'required|array|min:1',
                'categories.*' => 'required|uuid|exists:categories,category_id',
            ])->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        }

        // Crear registro
        $customer = CustomerRegistration::create($validated);

        // Traer detalles de ciudades y categorías
        $citiesInfo = City::whereIn('city_id', $validated['cities'])
            ->get(['city_id as id', 'name']);

        $categoriesInfo = Category::whereIn('category_id', $validated['categories'])
            ->get(['category_id as id', 'name']);

        $customer->cities = $citiesInfo;
        $customer->categories = $categoriesInfo;

        return $this->created('Registro creado exitosamente', $customer);
    }

    /**
     * Mostrar un registro específico
     */
    public function show($id)
    {
        $customer = CustomerRegistration::find($id);

        if (!$customer) {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }

        return response()->json($customer, 200);
    }

    /**
     * Actualizar un registro
     */
    public function update(Request $request, $id)
    {
        $customer = CustomerRegistration::find($id);

        if (!$customer) {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }

        $validated = $request->validate([
            'name'    => 'sometimes|string|max:255',
            'email'   => 'sometimes|email|max:255',
            'phone'   => 'sometimes|string|max:20',
            'country' => 'sometimes|string',
            'cities'  => 'sometimes|array',
        ]);

        $customer->update($validated);

        return response()->json([
            'message' => 'Registro actualizado correctamente',
            'data' => $customer
        ], 200);
    }

    /**
     * Eliminar un registro
     */
    public function destroy($id)
    {
        $customer = CustomerRegistration::find($id);

        if (!$customer) {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }

        $customer->delete();

        return response()->json(['message' => 'Registro eliminado correctamente'], 200);
    }
}
