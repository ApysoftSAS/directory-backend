<?php

namespace Database\Seeders;

use App\Models\Payment;
use App\Models\Plans;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        $plans = Plans::all();

        foreach (range(1, 1000) as $i) {

            $plan = $plans->random();

            $numberOfMonths = fake()->randomElement([1, 3, 6, 12]);

            $subtotal = $plan->price_in_cents * $numberOfMonths;

            // Simular descuento
            $discountPercent = fake()->boolean(30) ? fake()->randomElement([5, 10, 15]) : 0;
            $discountAmount = $discountPercent > 0
                ? intval($subtotal * ($discountPercent / 100))
                : 0;

            // Simular impuesto 19%
            $tax = intval(($subtotal - $discountAmount) * 0.19);

            $total = $subtotal - $discountAmount + $tax;

            // Simular fee Wompi (2.9% + 900 COP aprox)
            $gatewayFee = intval(($total * 0.029) + 900);

            $netReceived = $total - $gatewayFee;

            $status = fake()->randomElement([
                'PENDING',
                'APPROVED',
                'DECLINED',
                'ERROR',
                'EXPIRED',
            ]);

            Payment::create([
                'payment_id' => Str::uuid(),
                'reference' => 'PAY-' . strtoupper(Str::random(10)),
                'wompi_transaction_id' => $status === 'APPROVED'
                    ? 'WOMPI-' . Str::random(12)
                    : null,
                'status' => $status,

                'subtotal_in_cents' => $subtotal,
                'discount_in_cents' => $discountAmount,
                'tax_in_cents' => $tax,
                'total_in_cents' => $total,

                'discount_value' => $discountPercent ?: null,

                'payment_gateway_fee_in_cents' => $status === 'APPROVED' ? $gatewayFee : null,
                'net_received_in_cents' => $status === 'APPROVED' ? $netReceived : null,

                'currency' => 'COP',
                'plan_id' => $plan->plan_id,
                'plan_snapshot' => [
                    'name' => $plan->name,
                    'price_in_cents' => $plan->price_in_cents,
                    'duration_days' => $plan->duration_days,
                ],
                'number_of_months' => $numberOfMonths,
                'customer_email' => fake()->safeEmail(),

                'raw_response' => $status === 'APPROVED'
                    ? [
                        'id' => 'WOMPI-' . Str::random(12),
                        'status' => 'APPROVED',
                        'amount_in_cents' => $total,
                        'currency' => 'COP'
                    ]
                    : null,

                'finalized_at' => in_array($status, ['APPROVED', 'DECLINED', 'ERROR', 'EXPIRED'])
                    ? now()
                    : null,
            ]);
        }
    }
}