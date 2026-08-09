<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionActivationLogs;
use App\Models\Payment;
use App\Models\Plans;
use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Traits\ApiResponse;
use App\Utils\AesUtil;

class SubscriptionActivationLogsController extends Controller
{
    use ApiResponse;

    public function store(Request $request): JsonResponse
    {
        // ✅ 1. Autenticación primero
        $adminId = auth('api')->id();
        if (!$adminId) {
            return $this->unauthorized('No se pudo identificar al administrador. Inicie sesión nuevamente.');
        }

        // ✅ 2. Validar campos cifrados
        $rawValidator = Validator::make($request->all(), [
            'data' => 'required|string',
            'iv'   => 'required|string',
        ]);

        if ($rawValidator->fails()) {
            return $this->validationError($rawValidator->errors());
        }

        // ✅ 3. Descifrar payload
        $aesUtil = new AesUtil();
        $payload = $aesUtil->decryptPayload(
            $request->input('data'),
            $request->input('iv')
        );

        if (!$payload) {
            return $this->badRequest('No se pudo descifrar la información.');
        }

        // ✅ 4. Validar campos del payload descifrado
        $validator = Validator::make($payload, [
            'subscription_id' => 'required|string|exists:business_subscriptions,subscription_id',
            'business_id'     => 'required|uuid',
            'plan_id'         => 'required|string|exists:plans,plan_id',
            'reason_code' => 'required|in:FRAUD,INVOICE_OVERDUE,PAYMENT_REJECTED,POLICY_VIOLATION,CUSTOMER_REQUEST,ADMIN_SUSPENSION,ACTIVATION_ERROR,OTHER',
            'observation'     => 'nullable|string|min:10',
            'transaction_id'  => 'nullable|string|max:100',
            'status'          => 'nullable|string|in:APPROVED,REVOKED',
            'reference_id'    => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors());
        }

        // ✅ 5. Validar archivo por separado (no viene cifrado)
        $fileValidator = Validator::make($request->allFiles(), [
            'proof_file' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
        ]);

        if ($fileValidator->fails()) {
            return $this->validationError($fileValidator->errors());
        }

        $referenceId   = $payload['reference_id'] ?? null;
        $transactionId = $payload['transaction_id'] ?? null;
        $status        = $payload['status'] ?? null;
        // ✅ 6. Validaciones de Payment solo si vienen los IDs
        if ($referenceId || $transactionId) {
            if ($transactionId) {
                $existingTransaction = Payment::where('wompi_transaction_id', $transactionId)->first();
                if ($existingTransaction) {
                    return $this->conflict('El ID de transacción ya existe en el sistema.');
                }
            }

            if ($referenceId) {
                $existingPayment = Payment::where('reference', $referenceId)->first();

                if (!$existingPayment) {
                    return $this->notFound('El reference_id no existe en el sistema.');
                }

                if ($existingPayment->status === 'APPROVED' && $status === 'APPROVED') {
                    return $this->conflict("El pago con referencia {$referenceId} ya fue aprobado. No se permiten registros duplicados.");
                }
            }
        }

        if ($status === 'REVOKED') {
            $log = SubscriptionActivationLogs::create([
                'subscription_id'       => $payload['subscription_id'],
                'business_id'           => $payload['business_id'],
                'plan_id'               => $payload['plan_id'],
                'reason_code'           => $payload['reason_code'],
                'observation'           => $payload['observation'] ?? null,
                'transaction_id'        => $transactionId,
                'activated_by_admin_id' => $adminId,
                'activated_at'          => now(),
            ]);

            $payment = Payment::where('reference', $referenceId)->first();

            $payment->update([
                'status'               => $status,
                'wompi_transaction_id' => $transactionId,
                'approved_at'          => now(),
            ]);
            BusinessSubscriptions::updateOrCreate(
                ['business_id' => $validator->getData()['business_id']],
                [
                    'active'    => false,
                ]
            );
            return $this->created('Suscripción revocada y log registrado con éxito.', [
                'log'     => $log,
                'payment' => $payment,
            ]);
        }

        // ✅ 7. Procesar
        try {
            return DB::transaction(function () use ($payload, $request, $adminId, $transactionId, $referenceId, $status) {

                $proofPath = null;
                if ($request->hasFile('proof_file')) {
                    $proofPath = $request->file('proof_file')->store('proofs/activations', 'public');
                }

                $payment        = null;
                $numberOfMonths = 1; // Default para cortesía

                if ($transactionId && $referenceId) {
                    // ✅ Flujo pago manual verificado
                    $payment = Payment::where('reference', $referenceId)->first();

                    $payment->update([
                        'status'               => $status,
                        'wompi_transaction_id' => $transactionId,
                        'approved_at'          => now(),
                    ]);

                    $numberOfMonths = $payment->number_of_months;
                    $this->activateSubscriptionManually($payment, $numberOfMonths);
                } else {
                    // ✅ Flujo cortesía — sin Payment, sin prorrateo
                    $this->activateCourtesySubscription($payload, $numberOfMonths);
                }

                // ✅ Log siempre se registra
                $log = SubscriptionActivationLogs::create([
                    'subscription_id'       => $payload['subscription_id'],
                    'business_id'           => $payload['business_id'],
                    'plan_id'               => $payload['plan_id'],
                    'reason_code'           => $payload['reason_code'],
                    'observation'           => $payload['observation'] ?? null,
                    'transaction_id'        => $transactionId,
                    'proof_url'             => $proofPath,
                    'payment_id'            => $payment?->payment_id,
                    'activated_by_admin_id' => $adminId,
                    'activated_at'          => now(),
                ]);

                return $this->created('Suscripción activada y log registrado con éxito.', [
                    'log'     => $log,
                    'payment' => $payment,
                ]);
            });
        } catch (\Exception $e) {
            return $this->serverError('No se pudo procesar la activación: ' . $e->getMessage());
        }
    }

    // ============================================================
    // ACTIVACIÓN CON PAGO MANUAL (con prorrateo si ya tiene plan)
    // ============================================================
    private function activateSubscriptionManually(Payment $payment, int $numberOfMonths): void
    {
        $business = Business::where('email', $payment->customer_email)->first();
        if (!$business) {
            throw new \Exception('No se encontró la empresa asociada al pago.');
        }

        $nuevoPlan = Plans::where('plan_id', $payment->plan_id)->first();
        if (!$nuevoPlan) {
            throw new \Exception('El plan asociado al pago no existe.');
        }

        $subscription = BusinessSubscriptions::where('business_id', $business->business_id)->first();

        // Sin suscripción activa — crear nueva
        if (!$subscription || !$subscription->isActive()) {
            BusinessSubscriptions::updateOrCreate(
                ['business_id' => $business->business_id],
                [
                    'plan_id'   => $payment->plan_id,
                    'starts_at' => now(),
                    'ends_at'   => now()->addMonths($numberOfMonths),
                    'active'    => true,
                ]
            );
            return;
        }

        // Con suscripción activa — prorrateo
        $planViejo        = $subscription->plan;
        $valorDiarioViejo = $planViejo->price / 30;
        $diasRestantes    = max(0, now()->diffInDays($subscription->ends_at, false));
        $creditoAFavor    = $diasRestantes * $valorDiarioViejo;

        $montoPagadoHoy = $payment->total_in_cents / 100;
        $bolsaTotal     = $montoPagadoHoy + $creditoAFavor;

        $valorDiarioNuevo = $nuevoPlan->price / 30;
        $nuevosDias       = floor($bolsaTotal / $valorDiarioNuevo);

        if ($nuevosDias <= 0) {
            throw new \Exception('El monto es insuficiente para activar el plan seleccionado.');
        }

        $subscription->update([
            'plan_id'   => $payment->plan_id,
            'starts_at' => now(),
            'ends_at'   => now()->addDays($nuevosDias),
            'active'    => true,
        ]);
    }

    // ============================================================
    // ACTIVACIÓN DE CORTESÍA (sin pago, sin prorrateo)
    // ============================================================
    private function activateCourtesySubscription(array $payload, int $numberOfMonths): void
    {
        $subscription = BusinessSubscriptions::where('business_id', $payload['business_id'])->first();

        if (!$subscription || !$subscription->isActive()) {
            BusinessSubscriptions::updateOrCreate(
                ['business_id' => $payload['business_id']],
                [
                    'plan_id'   => $payload['plan_id'],
                    'starts_at' => now(),
                    'ends_at'   => now()->addMonths($numberOfMonths),
                    'active'    => true,
                ]
            );
            return;
        }

        // Ya tiene suscripción activa — extiende desde donde termina
        $subscription->update([
            'plan_id'  => $payload['plan_id'],
            'ends_at'  => $subscription->ends_at->addMonths($numberOfMonths),
            'active'   => true,
        ]);
    }
}
