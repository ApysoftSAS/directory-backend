<?php

namespace Database\Factories;

use App\Models\BusinessRegistration;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BusinessRegistrationFactory extends Factory
{
    protected $model = BusinessRegistration::class;

    public function definition()
    {
        // 1️⃣ Seleccionar ciudad existente
        $city = City::inRandomOrder()->first();

        // 2️⃣ Obtener el país mediante la ciudad
        $country = Country::find($city->country_id);

        // 3️⃣ Seleccionar una categoría
        $category = Category::inRandomOrder()->first();

        return [
            'business_registrations_id' => Str::uuid(),

            'category_id' => $category->category_id,
            'name' => $this->faker->company,
            'description' => $this->faker->paragraph,
            'address' => $this->faker->streetAddress,

            'city_id' => $city->city_id,
            'country_id' => $country->country_id,

            'phone1' => '+57 ' . $this->faker->numerify('3## #######'),
            'phone2' => null,
            'whatsapp' => '+57 ' . $this->faker->numerify('3## #######'),
            'email' => $this->faker->companyEmail,
            'website' => $this->faker->url,

            'logo' => $this->faker->imageUrl(300, 300, 'business', true, 'logo'),

            'images' => [
                $this->faker->imageUrl(800, 600, 'business', true),
                $this->faker->imageUrl(800, 600, 'office', true),
                $this->faker->imageUrl(800, 600, 'shop', true),
            ],

            'status' => $this->faker->randomElement(['pending']),

            'schedule' => [
                ['day' => 'Lunes', 'open' => '08:00', 'close' => '18:00'],
                ['day' => 'Martes', 'open' => '08:00', 'close' => '18:00'],
                ['day' => 'Miércoles', 'open' => '08:00', 'close' => '18:00'],
                ['day' => 'Jueves', 'open' => '08:00', 'close' => '18:00'],
                ['day' => 'Viernes', 'open' => '08:00', 'close' => '18:00'],
            ],

            'social_media' => [
                ['platform' => 'facebook', 'url' => $this->faker->url],
                ['platform' => 'instagram', 'url' => $this->faker->url],
            ],

            'lat' => 5.3402070 + $this->faker->randomFloat(6, -0.05, 0.05),
            'lng' => -72.3986951 + $this->faker->randomFloat(6, -0.05, 0.05),

            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
