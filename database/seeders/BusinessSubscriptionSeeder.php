<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Models\Plans;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BusinessSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $basic = Plans::where('name', 'Básico')->firstOrFail();
        $premium = Plans::where('name', 'Premium')->firstOrFail();

        $totalBusinesses = Business::count();

        $basicCount = (int) ($totalBusinesses * 0.10);   // 10%
        $premiumCount = (int) ($totalBusinesses * 0.20); // 20%

        $businesses = Business::inRandomOrder()->get();

        $basicBusinesses = $businesses->splice(0, $basicCount);
        $premiumBusinesses = $businesses->splice(0, $premiumCount);

        // Básico
        foreach ($basicBusinesses as $business) {
            BusinessSubscriptions::create([
                'subscription_id' => Str::uuid(),
                'business_id' => $business->business_id,
                'plan_id' => $basic->plan_id,
                'starts_at' => now(),
                'ends_at' => now()->addDays($basic->duration_days),
                'active' => fake()->boolean(),
            ]);
        }

        // Premium
        foreach ($premiumBusinesses as $business) {
            BusinessSubscriptions::create([
                'subscription_id' => Str::uuid(),
                'business_id' => $business->business_id,
                'plan_id' => $premium->plan_id,
                'starts_at' => now(),
                'ends_at' => now()->addDays($premium->duration_days),
                'active' => fake()->boolean(),
            ]);
        }
    }
}