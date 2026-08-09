<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BusinessBranches;

class BusinessBranchesSeeder extends Seeder
{
    public function run(): void
    {
        // Crear entre 1 y 3 sucursales por negocio
        foreach (\App\Models\Business::all() as $business) {
            $count = rand(1, 2);
            BusinessBranches::factory()->count($count)->create([
                'business_id' => $business->business_id
            ]);
        }
    }
}
