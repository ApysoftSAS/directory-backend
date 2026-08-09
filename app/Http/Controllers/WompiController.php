<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Payment;
use App\Models\Plans;
use App\Models\BusinessSubscriptions;
use App\Models\Business;
use Illuminate\Support\Str;

class WebhookException extends \Exception
{
    public function __construct(string $message, int $code = 422)
    {
        parent::__construct($message, $code);
    }
}


class WompiController extends Controller
{
    public function checkBusinessEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $business = Business::where('email', $request->email)->first();

        if (!$business) {
            return response()->json(['exists' => false, 'message' => 'Correo no registrado'], 404);
        }

        $subActual = $business->activeSubscription; // Usando tu relación del Modelo
        $upgradeData = [
            'exists' => true,
            'business_name' => $business->name,
            'has_active_subscription' => false,
        ];

        if ($subActual) {
            $planViejo = $subActual->plan;
            $valorDiarioViejo = $planViejo->price / 30;
            $diasRestantes = max(0, now()->diffInDays($subActual->ends_at, false));

            $upgradeData['has_active_subscription'] = true;
            $upgradeData['current_plan_name'] = $planViejo->name;
            $upgradeData['days_extra'] = (int)$diasRestantes; // Días que "regalaremos"
        }

        return response()->json($upgradeData);
    }

    /**
     * Genera la firma de integridad para el frontend
     */
    public function generateSignature(Request $request)
    {
        try {
            Log::info("Request:", $request->all());
            // Validar que lleguen los datos necesarios
            $request->validate([
                'reference' => 'required|string',
                'plan' => 'required|Json',
                'currency' => 'required|string',
                'subtotal_in_cents' => 'required|integer',
                'discount_in_cents' => 'required|integer',
                'total_in_cents' => 'required|integer',
                'customer.email' => 'required|email',
                'number_of_months' => 'integer|min:1',
            ]);
            $business = Business::where('email', $request->input('customer.email'))->first();

            if (!$business) {
                return response()->json([
                    'error' => 'No se encontró ninguna empresa asociada a este correo electrónico.'
                ], 404);
            }

            $plan = json_decode($request->plan);
            //Validar que el plan exista
            $plan = Plans::where('plan_id', $plan->plan_id)->first();
            if (!$plan) {
                return response()->json([
                    'error' => 'El plan seleccionado no es válido o no existe en nuestro sistema.'
                ], 422);
            }

            $reference = $request->input('reference');
            $amountInCents = $request->input('total_in_cents');
            $currency = $request->input('currency');
            $email = $request->input('customer.email');
            $discount = $request->input('discount_in_cents');
            $number_of_months = $request->input('number_of_months', 1);
            // Obtener el secreto del .env (Asegúrate de que sea el de PRUEBAS)
            $secret = trim(config('services.wompi.integrity_secret'));

            if (!$secret) {
                return response()->json(['error' => 'Secreto de integridad no configurado en el servidor'], 500);
            }

            // REGLA DE ORO DE WOMPI: referencia + monto + moneda + secreto
            $rawString = $reference . $amountInCents . $currency . $secret;
            // Generar hash SHA256
            $signature = hash('sha256', $rawString);
            $subtotal = $request->input("subtotal_in_cents");
            $discountInCents = $request->input("discount_in_cents");
            $totalInCents = $request->input("total_in_cents");

            Payment::create([
                'reference' => $reference,
                'status' => 'PENDING',
                'subtotal_in_cents' => $subtotal,
                'discount_in_cents' => $discountInCents,
                'total_in_cents' => $totalInCents,
                'discount_value' => $plan->tax_percentage,
                'currency' => $currency,
                'plan_id' => $plan->plan_id,
                'plan_snapshot' => $plan,
                'number_of_months' => $number_of_months,
                'customer_email' => $email,
            ]);

            return response()->json([
                'signature' => $signature
            ]);
        } catch (\Exception $e) {
            Log::info("Wompi Error:", [
                "error" => $e->getMessage()
            ]);
            return response()->json([
                'error' => 'Error al generar firma',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Webhook: Wompi notifica cambios de estado
     */
     public function handleWebhook(Request $request)
    {
        Log::info('Wompi Webhook Incoming', $request->all());

        $payload = $request->all();
        $transaction = $payload['data']['transaction'] ?? null;

        // 1. Validación básica
        if (!$transaction || !isset($payload['signature'])) {
            return response()->json(['error' => 'invalid_payload'], 400);
        }

        if (!isset($transaction['reference'])) {
            return response()->json(['error' => 'missing_reference'], 400);
        }

        // 2. Buscar pago
        $payment = Payment::where('reference', $transaction['reference'])->first();

        if (!$payment) {
            return response()->json(['error' => 'payment_not_found'], 404);
        }

        /**
         * =================================
         * TEST DE FIRMA (solo sandbox)
         * =================================
         */
        $secret = trim(config('services.wompi.integrity_secret'));
        $rawString = $payment->reference
            . $payment->total_in_cents
            . $payment->currency
            . $secret;

        $payload['signature']['checksum'] = hash('sha256', $rawString);

        // 3. Validar firma
        if (!$this->isValidSignature($payload, true)) {
            return response()->json(['error' => 'invalid_signature'], 403);
        }

        // 4. Idempotencia
        if ($payment->isFinal()) {
            return response()->json(['status' => 'already_processed'], 200);
        }

        // 5. Procesamiento
        try {
            DB::transaction(function () use ($payment, $transaction, $payload) {

                $gatewayFee = $transaction['fee_details']['amount_in_cents'] ?? null;

                if (is_null($gatewayFee)) {
                    $gatewayFee = $payment->calculateWompiFee(
                        (int) $transaction['amount_in_cents']
                    );
                }

                $payment->update([
                    'status'                        => $transaction['status'],
                    'wompi_transaction_id'         => $transaction['id'],
                    'raw_response'                 => $payload,
                    'finalized_at'                 => now(),
                    'payment_gateway_fee_in_cents' => $gatewayFee,
                ]);

                if ($transaction['status'] === 'APPROVED') {
                    $this->activateSubscription($payment);
                }
            });

            return response()->json(['status' => 'ok'], 200);

        } catch (WebhookException $e) {
            Log::warning('Webhook domain error', [
                'error' => $e->getMessage(),
                'reference' => $payment->reference
            ]);

            return response()->json([
                'error' => $e->getMessage()
            ], $e->getCode());

        } catch (\Throwable $e) {
            Log::error('Webhook fatal error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'error' => 'internal_server_error'
            ], 500);
        }
    }

    /**
     * ============================
     * VALIDACIÓN DE FIRMA WOMPI
     * ============================
     */
    private function isValidSignature(array $payload, bool $isTest = false): bool
    {
        try {
            $receivedChecksum = $payload['signature']['checksum'] ?? null;
            if (!$receivedChecksum) {
                throw new \Exception('missing_checksum');
            }

            if ($isTest) {
                $payment = Payment::where(
                    'reference',
                    $payload['data']['transaction']['reference'] ?? null
                )->first();

                if (!$payment) {
                    throw new \Exception('payment_not_found_for_signature');
                }

                $secret = trim(config('services.wompi.integrity_secret'));
                $expected = hash(
                    'sha256',
                    $payment->reference
                        . $payment->total_in_cents
                        . $payment->currency
                        . $secret
                );

                return hash_equals($expected, $receivedChecksum);
            }

            $properties = $payload['signature']['properties'] ?? [];
            $timestamp  = $payload['timestamp'] ?? null;
            $secret     = config('services.wompi.events_secret');

            if (!$timestamp || empty($properties)) {
                throw new \Exception('invalid_signature_metadata');
            }

            $rawString = '';

            foreach ($properties as $prop) {
                $rawString .= $this->resolvePayloadValue($payload, $prop);
            }

            $rawString .= $timestamp . $secret;

            return hash_equals(
                hash('sha256', $rawString),
                $receivedChecksum
            );
        } catch (\Throwable $e) {
            Log::error('Signature error', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function resolvePayloadValue(array $payload, string $path)
    {
        $segments = explode('.', $path);
        $value = $payload['data'];

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                throw new \Exception("missing_payload_path: data.$path");
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * ============================
     * ACTIVACIÓN DE SUSCRIPCIÓN
     * ============================
     */
    private function activateSubscription(Payment $payment): void
    {
        $email = $payment->raw_response['data']['transaction']['customer_email'] ?? null;

        if (!$email) {
            throw new WebhookException('missing_customer_email');
        }

        $business = Business::where('email', $email)->first();
        if (!$business) {
            throw new WebhookException('business_not_found_by_email');
        }

        $subscription = BusinessSubscriptions::where(
            'business_id',
            $business->business_id
        )->first();

        $nuevoPlan = Plans::where('plan_id', $payment->plan_id)->first();
        if (!$nuevoPlan) {
            throw new WebhookException('plan_not_found');
        }

        // Nueva suscripción
        if (!$subscription || !$subscription->isActive()) {
            $this->createNewSubscription($payment, $business);
            return;
        }

        if (!$subscription->ends_at) {
            throw new WebhookException('subscription_missing_end_date');
        }

        $planViejo = $subscription->plan;
        if (!$planViejo) {
            throw new WebhookException('old_plan_not_found');
        }

        // ===== PRORRATEO =====
        $valorDiarioViejo = $planViejo->price / 30;
        $diasRestantes = max(0, now()->diffInDays($subscription->ends_at, false));
        $creditoAFavor = $diasRestantes * $valorDiarioViejo;

        $montoPagadoHoy = $payment->total_in_cents / 100;
        $bolsaTotal = $montoPagadoHoy + $creditoAFavor;

        $valorDiarioNuevo = $nuevoPlan->price / 30;
        $nuevosDias = floor($bolsaTotal / $valorDiarioNuevo);

        if ($nuevosDias <= 0) {
            throw new WebhookException('insufficient_amount_for_plan');
        }

        $subscription->update([
            'plan_id'   => $payment->plan_id,
            'starts_at' => now(),
            'ends_at'   => now()->addDays($nuevosDias),
            'active'    => true,
        ]);
    }

    private function createNewSubscription(Payment $payment, Business $business): void
    {
        BusinessSubscriptions::create([
            'business_id'     => $business->business_id,
            'plan_id'         => $payment->plan_id,
            'starts_at'       => now(),
            'ends_at'         => now()->addMonths($payment->number_of_months),
            'active'          => true,
            'subscription_id' => (string) Str::uuid(),
        ]);
    }
}
