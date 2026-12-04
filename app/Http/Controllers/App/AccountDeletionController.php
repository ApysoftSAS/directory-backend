<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccountDeletionRequest;
use App\Services\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    public function __construct(
        private readonly AccountDeletionService $service
    ) {}

    public function request(Request $request): JsonResponse
    {
        $user = Auth::guard('app')->user();
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $req = $this->service->request($user, $data['reason'] ?? null);

        return response()->json([
            'message'       => 'Solicitud registrada. Tu cuenta se eliminará en 7 días. Puedes cancelarla antes de esa fecha.',
            'scheduled_for' => $req->scheduled_for,
        ]);
    }

    public function cancel(): JsonResponse
    {
        $user = Auth::guard('app')->user();

        if ($this->service->cancel($user)) {
            return response()->json(['message' => 'Solicitud cancelada. Tu cuenta sigue activa.']);
        }

        return response()->json(['error' => 'No hay solicitud pendiente.'], 422);
    }

    public function status(): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $pending = AccountDeletionRequest::where('app_user_id', $user->app_user_id)
            ->where('status', 'pending')->first();

        return response()->json([
            'has_pending_request' => $pending !== null,
            'scheduled_for'      => $pending?->scheduled_for,
        ]);
    }
}
