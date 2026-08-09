<?php

namespace App\Http\Controllers;

use App\Models\VerifiedReviewBusiness;
use Illuminate\Http\Request;
use App\Utils\AesUtil;

class VerifiedReviewBusinessController extends Controller
{
    protected $aes;

    public function __construct(AesUtil $aes)
    {
        $this->aes = $aes;
    }

    /**
     * Listar todas las reseñas
     */
    public function index()
    {
        $reviews = VerifiedReviewBusiness::with('business')->get();

        return response()->json([
            'message' => $reviews->isEmpty() 
                ? 'No se encontraron reviews.'
                : 'Reviews encontradas.',
            'data' => $reviews
        ], $reviews->isEmpty() ? 404 : 200);
    }

    /**
     * Crear una nueva reseña (con AES opcional)
     */
    public function store(Request $request)
    {
        // Si viene encriptado: decrypt
        if ($request->has(['data', 'iv'])) {
            $payload = $this->aes->decryptPayload($request->data, $request->iv);

            if (!$payload) {
                return response()->json([
                    'message' => 'El payload encriptado es inválido.'
                ], 400);
            }

            $request->merge($payload);
        }

        $validated = $request->validate([
            'business_id' => 'required|exists:businesses,business_id',
            'user_name'   => 'required|string|max:255',
            'user_email'  => 'required|email|max:255',
            'rating'      => 'required|integer|min:1|max:5',
            'comment'     => 'nullable|string',
            'verified'    => 'boolean',
            'approved'    => 'boolean',
            'response'    => 'nullable|array',
        ]);

        $review = VerifiedReviewBusiness::create($validated);

        return response()->json([
            'message' => 'Review creada correctamente.',
            'data' => $review
        ], 201);
    }

    /**
     * Mostrar una reseña específica
     */
    public function show($id)
    {
        $review = VerifiedReviewBusiness::with('business')->find($id);

        if (!$review) {
            return response()->json([
                'message' => 'Review no encontrada.'
            ], 404);
        }

        return response()->json([
            'message' => 'Review encontrada.',
            'data' => $review
        ], 200);
    }

    /**
     * Actualizar una reseña (con AES opcional)
     */
    public function update(Request $request, $id)
    {
        $review = VerifiedReviewBusiness::find($id);

        if (!$review) {
            return response()->json([
                'message' => 'Review no encontrada.'
            ], 404);
        }

        // Si viene encriptado
        if ($request->has(['data', 'iv'])) {
            $payload = $this->aes->decryptPayload($request->data, $request->iv);

            if (!$payload) {
                return response()->json([
                    'message' => 'El payload encriptado es inválido.'
                ], 400);
            }

            $request->merge($payload);
        }

        $validated = $request->validate([
            'business_id' => 'sometimes|required|exists:businesses,business_id',
            'user_name'   => 'sometimes|required|string|max:255',
            'user_email'  => 'sometimes|required|email|max:255',
            'rating'      => 'sometimes|required|integer|min:1|max:5',
            'comment'     => 'nullable|string',
            'verified'    => 'boolean',
            'approved'    => 'boolean',
            'response'    => 'nullable|array',
        ]);

        $review->update($validated);

        return response()->json([
            'message' => 'Review actualizada correctamente.',
            'data' => $review
        ], 200);
    }

    /**
     * Eliminar una reseña
     */
    public function destroy($id)
    {
        $review = VerifiedReviewBusiness::find($id);

        if (!$review) {
            return response()->json([
                'message' => 'Review no encontrada.'
            ], 404);
        }

        $review->delete();

        return response()->json([
            'message' => 'Review eliminada correctamente.'
        ], 200);
    }

    /**
     * Reviews por negocio
     */
    public function reviewsByBusiness($business_id)
    {
        $reviews = VerifiedReviewBusiness::with('business')
            ->where('business_id', $business_id)
            ->get();

        return response()->json([
            'message' => $reviews->isEmpty()
                ? 'No se encontraron reviews para este negocio.'
                : 'Reviews encontradas.',
            'data' => $reviews
        ], $reviews->isEmpty() ? 404 : 200);
    }
}
