<?php

namespace App\Http\Controllers;

use App\Models\BusinessRegistration;
use App\Models\City;
use App\Models\Country;
use App\Models\Category;
use App\Models\Business;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use App\Utils\AesUtil;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class BusinessRegistrationController extends Controller
{
    use ApiResponse;

    /**
     * Listar todos los negocios
     */
    public function index(): JsonResponse
    {
        $businesses = BusinessRegistration::with(['category', 'city', 'country'])->get();
        return $this->success('Listado de negocios obtenido correctamente.', $businesses);
    }

    /**
     * Crear un nuevo negocio
     */
    public function store(Request $request): JsonResponse
    {
        // Validar que lleguen los campos encriptados
        $request->validate([
            'data'     => 'required|string',
            'iv'       => 'required|string',
            'photos'   => 'nullable|array|max:6',
            'photos.*' => 'image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'photos.max'   => 'Solo puedes subir un máximo de 6 fotos.',
            'photos.*.max' => 'Cada imagen debe pesar menos de 5MB.',
        ]);
        // Desencriptar payload
        $aesUtil = new AesUtil();
        $payload = $aesUtil->decryptPayload($request->input('data'), $request->input('iv'));

        if (!$payload) {
            return $this->badRequest('No se pudo descifrar la información.');
        }

        // Validar datos desencriptados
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

        // Validaciones dependientes de la base de datos
        if (!Category::where('category_id', $validated['category_id'])->exists()) {
            return $this->validationError(['category_id' => ['La categoría no existe.']]);
        }

        if (!Country::where('country_id', $validated['country_id'])->exists()) {
            return $this->validationError(['country_id' => ['El país no existe.']]);
        }

        $city = City::where('city_id', $validated['city_id'])
            ->where('country_id', $validated['country_id'])
            ->first();

        if (!$city) {
            return $this->validationError(['city_id' => ['La ciudad no pertenece al país indicado.']]);
        }

        // Mapear businessName → name
        $validated['name'] = $validated['businessName'];
        unset($validated['businessName']);

        // Validar duplicados
        $duplicate = BusinessRegistration::where([
            'name'       => $validated['name'],
            'address'    => $validated['address'],
            'country_id' => $validated['country_id'],
            'city_id'    => $validated['city_id'],
        ])->first();

       if ($duplicate) {
        return $this->conflict(
            "Ya existe una empresa registrada con estos datos.",
            ['existing_business_id' => $duplicate->business_id]
        );
    }

    // ► GUARDAR IMÁGENES
    $images = [];
    if ($request->hasFile('photos')) {
        foreach ($request->file('photos') as $photo) {
            $path = $photo->store('businesses', 'public');
            $images[] = Storage::disk('public')->url($path);
        }
    }
    $validated['images'] = $images;

    $validated['status'] = 'pending';

        // Crear negocio
        try {
            $business = BusinessRegistration::create($validated);
            return $this->created('Negocio registrado correctamente.', $business);
        } catch (\Exception $e) {
            return $this->serverError($e->getMessage());
        }
    }

    /**
     * Mostrar un negocio por ID
     */
    public function show($id): JsonResponse
    {
        $business = BusinessRegistration::with(['category', 'city', 'country'])->find($id);
        return $business
            ? $this->success('Negocio encontrado.', $business)
            : $this->notFound('Negocio no encontrado.');
    }

    /**
     * Actualizar un negocio
     */
    public function update(Request $request, $id): JsonResponse
    {
        $business = BusinessRegistration::find($id);
        if (!$business) return $this->notFound('Negocio no encontrado.');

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

        if (isset($validated['city_id'], $validated['country_id'])) {
            $city = City::where('city_id', $validated['city_id'])
                ->where('country_id', $validated['country_id'])
                ->first();

            if (!$city) {
                return $this->validationError(['city_id' => ['La ciudad no pertenece al país indicado.']]);
            }
        }

        $business->update($validated);
        return $this->success('Negocio actualizado correctamente.', $business);
    }

    /**
     * Eliminar un negocio
     */
    public function destroy($id): JsonResponse
    {
        $business = BusinessRegistration::find($id);
        if (!$business) return $this->notFound('Negocio no encontrado.');

        try {
            $business->delete();
            return $this->success('Negocio eliminado correctamente.');
        } catch (\Exception $e) {
            return $this->serverError('Error al eliminar el negocio.');
        }
    }

    /**
     * Listar negocios por estado
     */
    public function getByStatus($status): JsonResponse
    {
        $allowed = ['pending', 'approved', 'rejected'];
        $limit = request()->get('limit', 10);

        if (!in_array($status, $allowed)) {
            return $this->validationError(['status' => ['El estado proporcionado no es válido.']]);
        }

        $businesses = BusinessRegistration::where('status', $status)
            ->with(['category', 'city', 'country'])
            ->paginate($limit);

        return $this->success("Listado de negocios con estado '{$status}' obtenido correctamente.", $businesses);
    }

    /**
     * Filtrar negocios
     */
    public function getByFilters(Request $request): JsonResponse
    {
        $allowedStatus = ['pending', 'approved', 'rejected'];
        if ($request->status && !in_array($request->status, $allowedStatus)) {
            return $this->validationError(['status' => ['El estado proporcionado no es válido.']]);
        }

        $query = BusinessRegistration::with(['category', 'city', 'country']);

        if ($request->status) $query->where('status', $request->status);
        if ($request->name) $query->where('name', 'LIKE', '%' . $request->name . '%');
        if ($request->category_id) $query->where('category_id', $request->category_id);
        if ($request->country_id) $query->where('country_id', $request->country_id);
        if ($request->city_id) $query->where('city_id', $request->city_id);
        if ($request->date_from) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to) $query->whereDate('created_at', '<=', $request->date_to);
        $query->orderBy('name', 'asc');
        $limit = $request->get('limit', 10);
        $results = $query->paginate($limit);

        return $this->success('Listado de negocios filtrado correctamente.', $results);
    }

    /**
     * Aprovar un negocio
     */
    public function approve(string $id): JsonResponse
    {
        $registration = BusinessRegistration::find($id);

        if (!$registration) {
            return $this->notFound('Negocio no encontrado.');
        }

        try {
            DB::transaction(function () use ($registration) {
                Business::create([
                    'business_id'  => $registration->getKey(), // 👈 MISMO UUID
                    'name'         => $registration->name,
                    'category_id'  => $registration->category_id,
                    'description'  => $registration->description,
                    'address'      => $registration->address,
                    'city_id'      => $registration->city_id,
                    'country_id'   => $registration->country_id,
                    'phone1'       => $registration->phone1,
                    'phone2'       => $registration->phone2,
                    'whatsapp'     => $registration->whatsapp,
                    'email'        => $registration->email,
                    'website'      => $registration->website,
                    'logo'         => $registration->logo,
                    'images'       => $registration->images,
                    'schedule'     => $registration->schedule,
                    'social_media' => $registration->social_media,
                    'lat'          => $registration->lat,
                    'lng'          => $registration->lng,
                    'status'       => 'approved',
                ]);
                $registration->delete();
            });
            return $this->success('Negocio aprobado.');
        } catch (\Throwable $e) {
            return $this->serverError('Error al aprobar el negocio.');
        }
    }

    public function reject(string $id): JsonResponse
    {
        $registration = BusinessRegistration::find($id);
        if (!$registration) {
            return $this->notFound('Negocio no encontrado.');
        }
        try {
            DB::transaction(function () use ($registration) {
                $registration->update([
                    'status' => 'rejected'
                ]);
                $registration->delete();
            });
            return $this->success('Negocio rechazado correctamente.');
        } catch (\Throwable $e) {
            return $this->serverError('Error al rechazar el negocio.');
        }
    }
}
