<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\Country;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $cities = [
            'Colombia' => ['Yopal'],
        ];

        foreach ($cities as $countryName => $cityList) {
            // 🔍 Buscar país por nombre
            $country = Country::where('name', $countryName)->first();

            if ($country) {
                foreach ($cityList as $cityName) {
                    City::create([
                        'name' => $cityName,
                        'country_id' => $country->country_id, // 👈 UUID correcto
                        'active' => true,
                    ]);
                }
            } else {
                $this->command->warn("⚠️ País no encontrado: {$countryName}");
            }
        }
    }
}
