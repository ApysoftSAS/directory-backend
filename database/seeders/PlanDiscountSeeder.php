<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Plans;
use App\Models\PlanDiscount;

class PlanDiscountSeeder extends Seeder
{
    public function run(): void
    {
        // Traer planes
        $basic = Plans::where('name', 'Básico')->first();
        $gold = Plans::where('name', 'Gold')->first();
        $premium = Plans::where('name', 'Premium')->first();

        // Descuentos GOLD
        $goldDiscounts = [
            [
                'months' => 3,
                'discount_type' => 'percentage',
                'discount_value' => 10,
            ],
            [
                'months' => 6,
                'discount_type' => 'percentage',
                'discount_value' => 20,
            ],
            [
                'months' => 12,
                'discount_type' => 'percentage',
                'discount_value' => 30,
            ],
        ];

        foreach ($goldDiscounts as $discount) {
            PlanDiscount::create([
                'id' => Str::uuid(),
                'plan_id' => $gold->plan_id,
                'months' => $discount['months'],
                'discount_type' => $discount['discount_type'],
                'discount_value' => $discount['discount_value'],
                'active' => true,
            ]);
        }

        // Descuentos PREMIUM
        $premiumDiscounts = [
            [
                'months' => 3,
                'discount_type' => 'percentage',
                'discount_value' => 15,
            ],
            [
                'months' => 6,
                'discount_type' => 'percentage',
                'discount_value' => 25,
            ],
            [
                'months' => 12,
                'discount_type' => 'percentage',
                'discount_value' => 35,
            ],
        ];

        foreach ($premiumDiscounts as $discount) {
            PlanDiscount::create([
                'id' => Str::uuid(),
                'plan_id' => $premium->plan_id,
                'months' => $discount['months'],
                'discount_type' => $discount['discount_type'],
                'discount_value' => $discount['discount_value'],
                'active' => true,
            ]);
        }

        // Básico normalmente no tiene descuentos,
        // pero si algún día quieres, aquí es donde va 😉
    }
}
