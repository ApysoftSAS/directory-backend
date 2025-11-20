<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Country;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'Colombia', 'code' => 'CO', 'active' => true],
        ];

        foreach ($countries as $country) {
            Country::firstOrCreate(
                ['name' => $country['name']], // Evita duplicados
                $country
            );
        }
    }
}
