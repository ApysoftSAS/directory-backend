<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Tags;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition()
    {
        // 1️⃣ Seleccionar una ciudad real
        $city = City::inRandomOrder()->first();

        // 2️⃣ Su país real viene de la ciudad
        $country = Country::find($city->country_id);

        // 3️⃣ Seleccionar categoría real
        $category = Category::inRandomOrder()->first();

        // 4️⃣ Tags reales
        $tagIds = Tags::pluck('tag_id')->toArray();

        

        return [
            'business_id' => Str::uuid(),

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
            'tags' => $this->faker->randomElements($tagIds, rand(1, 3)),

            'status' => 'approved',

            'schedule' => [
                ['day' => 'Lunes', 'open' => '07:00', 'close' => '22:00'],
                ['day' => 'Martes', 'open' => '07:00', 'close' => '22:00'],
                ['day' => 'Miércoles', 'open' => '07:00', 'close' => '22:00'],
                ['day' => 'Jueves', 'open' => '07:00', 'close' => '22:00'],
                ['day' => 'Viernes', 'open' => '07:00', 'close' => '23:00'],
                ['day' => 'Sábado', 'open' => '08:00', 'close' => '23:00'],
                ['day' => 'Domingo', 'open' => '08:00', 'close' => '18:00'],
            ],

            'social_media' => [
                ['platform' => 'facebook', 'url' => $this->faker->url],
                ['platform' => 'instagram', 'url' => $this->faker->url],
            ],

            'lat' => 5.3402070 + $this->faker->randomFloat(6, -0.05, 0.05),
            'lng' => -72.3986951 + $this->faker->randomFloat(6, -0.05, 0.05),
        ];
    }
}
