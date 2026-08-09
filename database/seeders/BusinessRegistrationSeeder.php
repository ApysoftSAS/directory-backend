<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\BusinessRegistration;

class BusinessRegistrationSeeder extends Seeder
{
    public function run(): void
    {
        BusinessRegistration::factory()->count(100)->create();
    }
}
