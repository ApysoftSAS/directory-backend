<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CouponClaim;
use App\Services\QrTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Genera el payload del QR dinamico que el consumidor muestra en la caja.
 *
 * El frontend lo llama cada 25 segundos (antes de que expire la ventana de
 * 30) y regenera el codigo QR en pantalla. Una captura de pantalla compartida
 * deja de servir al siguiente ciclo.
 */
class QrController extends Controller
{
    public function __construct(
        private readonly QrTokenService $qrTokens
    ) {}

    /**
     * @param  string  $claimId  UUID del cupon reclamado
     */
    public function generate(string $claimId): JsonResponse
    {
        $user = Auth::guard('app')->user();

        $claim = CouponClaim::where('app_user_id', $user->app_user_id)
            ->where('coupon_claim_id', $claimId)
            ->first();

        if (! $claim) {
            return response()->json(['error' => 'Cupón no encontrado.'], 404);
        }

        if (! $claim->isRedeemable()) {
            return response()->json([
                'error'  => 'Este cupón ya no se puede canjear.',
                'status' => $claim->status,
            ], 422);
        }

        $data = $this->qrTokens->generate($claim->coupon_claim_id);

        return response()->json([
            'qr_payload'  => $claim->coupon_claim_id.'.'.$data['token'],
            'code'        => $claim->code,
            'expires_in'  => $data['expires_in'],
            'claim_status' => $claim->status,
        ]);
    }
}
