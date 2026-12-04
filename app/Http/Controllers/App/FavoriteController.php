<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Favorite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Favoritos del usuario final.
 *
 * Los favoritos no son solo una lista de guardados: son la senal principal de
 * segmentacion del motor de bonos. Un usuario que marca un negocio recibe con
 * prioridad sus promociones.
 */
class FavoriteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $favorites = $user->favoriteBusinesses()
            ->with(['category', 'city'])
            ->orderByDesc('favorites.created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($favorites);
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $data = $request->validate([
            'business_id' => ['required', 'uuid', 'exists:businesses,business_id'],
        ]);

        $business = Business::findOrFail($data['business_id']);

        // Solo se pueden marcar negocios publicados. Un negocio pendiente o
        // rechazado no deberia poder acumular seguidores.
        if ($business->status !== 'approved') {
            return response()->json(['error' => 'Este negocio no está disponible.'], 422);
        }

        // firstOrCreate ademas del indice unico: marcar dos veces desde dos
        // pestanas no debe devolver un error de base de datos al usuario.
        $favorite = Favorite::firstOrCreate(
            [
                'app_user_id' => $user->app_user_id,
                'business_id' => $business->business_id,
            ],
            ['favorite_id' => (string) Str::uuid()]
        );

        return response()->json([
            'message'  => 'Negocio agregado a favoritos.',
            'favorite' => $favorite,
        ], $favorite->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(string $businessId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        Favorite::where('app_user_id', $user->app_user_id)
            ->where('business_id', $businessId)
            ->delete();

        return response()->json(['message' => 'Negocio retirado de favoritos.']);
    }

    /**
     * Consulta rapida para pintar el corazon en la ficha del negocio.
     */
    public function check(string $businessId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $exists = Favorite::where('app_user_id', $user->app_user_id)
            ->where('business_id', $businessId)
            ->exists();

        return response()->json(['is_favorite' => $exists]);
    }
}
