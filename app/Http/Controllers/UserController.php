<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;

class UserController extends Controller
{

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->query('per_page', 15);

        $query = User::query();

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json(
            UserResource::collection($users)
        );
    }


    public function show($id): JsonResponse
    {
        $user = User::where('user_id', $id)->firstOrFail();

        return response()->json(
            new UserResource($user)
        );
    }


    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $user = User::create($data);

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'user' => new UserResource($user)
        ], 201);
    }


    public function update(UpdateUserRequest $request, $id): JsonResponse
    {
        $user = User::where('user_id', $id)->firstOrFail();

        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'user' => new UserResource($user)
        ]);
    }


    public function destroy($id): JsonResponse
    {
        $user = User::where('user_id', $id)->firstOrFail();

        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado correctamente.'
        ]);
    }


    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        $user = auth('api')->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'error' => 'La contraseña actual es incorrecta.'
            ], 400);
        }


        if (Hash::check($request->new_password, $user->password)) {
            return response()->json([
                'error' => 'La nueva contraseña no puede ser igual a la actual.'
            ], 400);
        }


        $user->password = Hash::make($request->new_password);
        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->save();


        auth('api')->invalidate(true);


        return response()->json([
            'message' => 'Contraseña actualizada correctamente. Debe iniciar sesión nuevamente.'
        ]);
    }
}
