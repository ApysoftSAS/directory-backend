<?php

namespace Database\Factories;

use App\Models\BusinessBranches;
use App\Models\Business;
use App\Models\City;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BusinessBranchesFactory extends Factory
{
    protected $model = BusinessBranches::class;

    public function definition()
    {
        // Seleccionar un negocio existente
        $business = Business::inRandomOrder()->first();

        // Seleccionar ciudad real
        $city = City::inRandomOrder()->first();
        $country = Country::find($city->country_id);

        return [
            'business_branches_id' => Str::uuid(),
            'name' => $this->faker->company,
            'business_id' => $business->business_id,
            'address' => $this->faker->streetAddress,
            'city_id' => $city->city_id,
            'country_id' => $country->country_id,
            'phone1' => '+57 ' . $this->faker->numerify('3## #######'),
            'phone2' => $this->faker->optional()->numerify('3## #######'),
            'whatsapp' => '+57 ' . $this->faker->numerify('3## #######'),
            'email' => $this->faker->optional()->companyEmail,
            'images' => [
                $this->faker->imageUrl(800, 600, 'business', true),
                $this->faker->imageUrl(800, 600, 'office', true),
                $this->faker->imageUrl(800, 600, 'shop', true),
            ],
            'status' => $this->faker->boolean(80),
            'schedule' => [
                ['day' => 'Lunes', 'open' => '08:00', 'close' => '20:00'],
                ['day' => 'Martes', 'open' => '08:00', 'close' => '20:00'],
                ['day' => 'Miércoles', 'open' => '08:00', 'close' => '20:00'],
                ['day' => 'Jueves', 'open' => '08:00', 'close' => '20:00'],
                ['day' => 'Viernes', 'open' => '08:00', 'close' => '20:00'],
                ['day' => 'Sábado', 'open' => '09:00', 'close' => '18:00'],
                ['day' => 'Domingo', 'open' => '09:00', 'close' => '16:00'],
            ],
            'social_media' => [],
            'lat' => 5.3402070 + $this->faker->randomFloat(6, -0.05, 0.05),
            'lng' => -72.3986951 + $this->faker->randomFloat(6, -0.05, 0.05),
        ];
    }
}
