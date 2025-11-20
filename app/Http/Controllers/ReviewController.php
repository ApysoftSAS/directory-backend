<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Listar todas las reseñas
     */
    public function index()
    {
        $reviews = Review::with('business')->get();

        if ($reviews->isEmpty()) {
            return response()->json([
                'message' => 'No se encontraron reviews.',
                'data' => []
            ], 404);
        }

        return response()->json([
            'message' => 'Reviews encontrados.',
            'data' => $reviews
        ], 200);
    }

    /**
     * Crear una nueva reseña
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'business_id' => 'required|exists:businesses,id',
            'user_name' => 'required|string|max:255',
            'user_email' => 'required|email|max:255',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string',
            'verified' => 'boolean',
            'approved' => 'boolean',
            'response' => 'nullable|array',
        ]);

        $review = Review::create($validated);

        return response()->json($review, 201);
    }

    /**
     * Mostrar una reseña específica
     */
    public function show($id)
    {
        $review = Review::with('business')->find($id);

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
     * Actualizar una reseña
     */
    public function update(Request $request, $id)
    {
        $review = Review::find($id);

        if (!$review) {
            return response()->json([
                'message' => 'Review no encontrada.'
            ], 404);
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
        $review = Review::find($id);

        if (!$review) {
            return response()->json([
                'message' => 'Review no encontrada.'
            ], 404);
        }

        $review->delete();

        return response()->json(null, 204);
    }

    public function reviewsByBusiness($business_id)
    {
       /* $reviews = Review::with('business')
            ->where('business_id', $business_id)
            ->get();*/
                $reviews = Review::where('business_id', $business_id)->get();


        if ($reviews->isEmpty()) {
            return response()->json([
                'message' => 'No se encontraron reviews para este negocio.',
                'data' => []
            ], 404);
        }

        return response()->json([
            'message' => 'Reviews encontradas.',
            'data' => $reviews
        ], 200);
    }
}
