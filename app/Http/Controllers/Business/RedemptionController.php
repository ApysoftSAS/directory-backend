<?php

namespace App\Http\Controllers\Business;

use App\Exceptions\CouponException;
use App\Http\Controllers\Controller;
use App\Models\BranchValidator;
use App\Models\CouponClaim;
use App\Models\RedemptionLog;
use App\Services\RedemptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Login del validador y operaciones de canje.
 *
 * El validador tiene una vista reducida: solo ve su sucursal, solo canjea
 * cupones, solo consulta el historial de lo que él mismo validó. No accede a
 * facturación, métricas globales ni puede crear bonos.
 */
class RedemptionController extends Controller
{
    public function __construct(
        private readonly RedemptionService $redemption
    ) {}

    // -----------------------------------------------------------------
    // Autenticación del validador
    // -----------------------------------------------------------------

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $validator = BranchValidator::where('email', mb_strtolower($data['email']))->first();

        if (! $validator || ! Hash::check($data['password'], $validator->password)) {
            return response()->json(['error' => 'Credenciales inválidas.'], 401);
        }

        if (! $validator->active) {
            return response()->json(['error' => 'Cuenta desactivada. Contacte al propietario del negocio.'], 403);
        }

        $token = Auth::guard('validator')->login($validator);

        return response()->json([
            'token'     => $token,
            'validator' => [
                'branch_validator_id' => $validator->branch_validator_id,
                'name'                => $validator->name,
                'branch'              => $validator->branch?->name,
                'business'            => $validator->business?->name,
            ],
        ]);
    }

    public function me(): JsonResponse
    {
        $v = Auth::guard('validator')->user();

        return response()->json([
            'branch_validator_id'  => $v->branch_validator_id,
            'name'                 => $v->name,
            'email'                => $v->email,
            'branch'               => $v->branch?->name,
            'business'             => $v->business?->name,
            'business_branches_id' => $v->business_branches_id,
        ]);
    }

    public function logout(): JsonResponse
    {
        Auth::guard('validator')->logout();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    // -----------------------------------------------------------------
    // Canje
    // -----------------------------------------------------------------

    /**
     * Canjea un cupón por código de texto (el usuario lo dicta).
     */
    public function redeemByCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:12'],
            'lat'  => ['nullable', 'numeric', 'between:-90,90'],
            'lng'  => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validator = Auth::guard('validator')->user();

        try {
            $claim = $this->redemption->redeemByCode(
                strtoupper(trim($data['code'])),
                $validator,
                $data['lat'] ?? null,
                $data['lng'] ?? null,
                $request->ip()
            );
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Cupón canjeado exitosamente.',
            'claim'   => $this->presentClaim($claim),
        ]);
    }

    /**
     * Canjea un cupón por el payload del QR dinámico.
     */
    public function redeemByQr(Request $request): JsonResponse
    {
        $data = $request->validate([
            'qr_payload' => ['required', 'string', 'max:200'],
            'lat'        => ['nullable', 'numeric', 'between:-90,90'],
            'lng'        => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $validator = Auth::guard('validator')->user();

        try {
            $claim = $this->redemption->redeemByQr(
                $data['qr_payload'],
                $validator,
                $data['lat'] ?? null,
                $data['lng'] ?? null,
                $request->ip()
            );
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Cupón canjeado exitosamente.',
            'claim'   => $this->presentClaim($claim),
        ]);
    }

    /**
     * Canje diferido: sin conexión en la caja, el validador almacena el canje
     * localmente y lo sincroniza después.
     */
    public function redeemDeferred(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'         => ['required', 'string', 'max:12'],
            'performed_at' => ['required', 'date', 'before_or_equal:now'],
            'lat'          => ['nullable', 'numeric'],
            'lng'          => ['nullable', 'numeric'],
        ]);

        $validator = Auth::guard('validator')->user();

        try {
            $claim = $this->redemption->redeemByCode(
                strtoupper(trim($data['code'])),
                $validator,
                $data['lat'] ?? null,
                $data['lng'] ?? null,
                $request->ip(),
                'deferred'
            );
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Canje diferido registrado.',
            'claim'   => $this->presentClaim($claim),
        ]);
    }

    // -----------------------------------------------------------------
    // Reversión
    // -----------------------------------------------------------------

    /**
     * Revierte un canje dentro de la ventana de 24 horas.
     *
     * Solo el propietario del negocio puede revertir, no el validador. Esto
     * evita que un validador borre la evidencia de un canje sospechoso.
     * La ruta se monta en el grupo del negocio, no del validador.
     */
    public function reverse(Request $request, string $claimId): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $claim = CouponClaim::findOrFail($claimId);

        // Verificar que el cupón pertenezca al negocio del usuario
        $coupon = $claim->coupon;
        if (! $coupon) {
            return response()->json(['error' => 'Cupón no encontrado.'], 404);
        }

        $business = $coupon->business;
        $this->authorize('manageContent', $business);

        try {
            $claim = $this->redemption->reverse(
                $claim,
                $data['reason'],
                Auth::guard('api')->id(),
                $request->ip()
            );
        } catch (CouponException $e) {
            return $e->render();
        }

        return response()->json([
            'message' => 'Canje revertido.',
            'claim'   => $claim,
        ]);
    }

    // -----------------------------------------------------------------
    // Historial
    // -----------------------------------------------------------------

    /**
     * Canjes realizados por este validador.
     */
    public function history(Request $request): JsonResponse
    {
        $validator = Auth::guard('validator')->user();

        $logs = RedemptionLog::where('branch_validator_id', $validator->branch_validator_id)
            ->with(['claim.coupon:coupon_id,title,type', 'claim.appUser:app_user_id,name'])
            ->orderByDesc('performed_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($logs);
    }

    private function presentClaim(CouponClaim $claim): array
    {
        return [
            'coupon_claim_id' => $claim->coupon_claim_id,
            'code'            => $claim->code,
            'status'          => $claim->status,
            'redeemed_at'     => $claim->redeemed_at,
            'coupon_title'    => $claim->coupon?->title,
            'business_name'   => $claim->coupon?->business?->name,
            'user_name'       => $claim->appUser?->name,
        ];
    }
}
