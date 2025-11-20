<?php

namespace App\Http\Controllers;

use App\Models\BusinessRegistration;
use App\Models\City;
use App\Models\Country;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Support\Facades\Log;
use App\Utils\AesUtil;

class BusinessRegistrationController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los negocios
     */
    public function index()
    {
        $businesses = BusinessRegistration::with('category')->get();
        return $this->success('Listado de negocios obtenido correctamente.', $businesses);
    }

    /**
     * Crear un nuevo negocio
     */
   public function store(Request $request)
{
    // 0️⃣ Validar que lleguen los campos encriptados
    $request->validate([
        'data' => 'required|string',
        'iv'   => 'required|string',
    ]);

    // 1️⃣ Desencriptar payload
    $aesUtil = new AesUtil();
    $payload = $aesUtil->decryptPayload(
        $request->input('data'),
        $request->input('iv')
    );

    if (!$payload) {
        return response()->json(['error' => 'No se pudo descifrar la información.'], 400);
    }

    // 2️⃣ Validar datos ya desencriptados
    try {
        $validated = validator($payload, [
            'name'          => 'required|string|max:255',
            'businessName'  => 'required|string|max:255',
            'description'   => 'nullable|string',
            'address'       => 'nullable|string|max:255',

            'category_id'   => 'required|string',
            'country_id'    => 'required|string',
            'city_id'       => 'required|string',

            'phone1'        => 'nullable|string|max:50',
            'phone2'        => 'nullable|string|max:50',
            'whatsapp'      => 'nullable|string|max:50',
            'email'         => 'nullable|email|max:255',
            'website'       => 'nullable|string|max:255',

            'schedule'      => 'nullable|array',
            'social_media'  => 'nullable|array',

            'lat'           => 'nullable|numeric',
            'lng'           => 'nullable|numeric',
        ])->validate();
    } catch (\Illuminate\Validation\ValidationException $e) {
        return $this->validationError($e->errors());
    }

    // 3️⃣ Validaciones extras que dependen de la BD
    if (!Category::where('category_id', $validated['category_id'])->exists()) {
        return $this->validationError([
            'category_id' => ['La categoría no existe.']
        ]);
    }

    if (!Country::where('country_id', $validated['country_id'])->exists()) {
        return $this->validationError([
            'country_id' => ['El país no existe.']
        ]);
    }

    // 4️⃣ Validar que city pertenezca al country
    $city = City::where('city_id', $validated['city_id'])
        ->where('country_id', $validated['country_id'])
        ->first();

    if (!$city) {
        return $this->validationError([
            'city_id' => ['La ciudad no pertenece al país indicado.']
        ]);
    }

    // 5️⃣ Mapear businessName → name
    $validated['name'] = $validated['businessName'];

    // 6️⃣ Validar duplicados
    $duplicate = BusinessRegistration::where([
        'name'        => $validated['name'],
        'address'     => $validated['address'],
        'country_id'  => $validated['country_id'],
        'city_id'     => $validated['city_id'],
    ])->first();

    if ($duplicate) {
        return $this->conflict("Ya existe una empresa registrada con estos datos.", [
            'existing_business_id' => $duplicate->business_id
        ]);
    }

    unset($validated['businessName']);

    // 7️⃣ Establecer status
    $validated['status'] = 'pending';

    // 8️⃣ Crear business
    try {
        $business = BusinessRegistration::create($validated);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'data' => $validated
        ], 500);
    }

    return response()->json([
        'message' => 'Negocio registrado correctamente.',
        'business' => $business
    ], 201);
}



    /**
     * Mostrar un negocio por ID
     */
    public function show($id)
    {
        $business = BusinessRegistration::with('category')->find($id);

        if (!$business) {
            return $this->notFound('Negocio no encontrado.');
        }

        return $this->success('Negocio encontrado.', $business);
    }

    /**
     * Actualizar un negocio
     * (solo datos, no imágenes)
     */
    public function update(Request $request, $id)
    {
        $business = BusinessRegistration::find($id);

        if (!$business) {
            return $this->notFound('Negocio no encontrado.');
        }

        // Validación básica (solo campos editables)
        try {
            $validated = $request->validate([
                'name'          => 'sometimes|string|max:255',
                'description'   => 'sometimes|string',
                'address'       => 'sometimes|string|max:255',

                'category_id'   => 'sometimes|string|exists:categories,category_id',
                'country_id'    => 'sometimes|string|exists:countries,country_id',
                'city_id'       => 'sometimes|string|exists:cities,city_id',

                'phone1'        => 'sometimes|string|max:50',
                'phone2'        => 'sometimes|string|max:50',
                'whatsapp'      => 'sometimes|string|max:50',
                'email'         => 'sometimes|email|max:255',
                'website'       => 'sometimes|string|max:255',

                'schedule'      => 'sometimes|array',
                'social_media'  => 'sometimes|array',

                'lat'           => 'sometimes|numeric',
                'lng'           => 'sometimes|numeric',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors());
        }

        // Validar city → country si ambos vienen
        if (isset($validated['city_id']) && isset($validated['country_id'])) {
            $city = City::where('city_id', $validated['city_id'])
                ->where('country_id', $validated['country_id'])
                ->first();

            if (!$city) {
                return $this->validationError([
                    'city_id' => ['La ciudad no pertenece al país indicado.']
                ]);
            }
        }

        $business->update($validated);

        return $this->success('Negocio actualizado correctamente.', $business);
    }

    /**
     * Eliminar un negocio
     */
    public function destroy($id)
    {
        $business = BusinessRegistration::find($id);

        if (!$business) {
            return $this->notFound('Negocio no encontrado.');
        }

        try {
            $business->delete();
        } catch (\Exception $e) {
            return $this->serverError('Error al eliminar el negocio.');
        }

        return $this->success('Negocio eliminado correctamente.');
    }
}
