<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Business;
use App\Models\Category;
use App\Models\Country;
use App\Models\City;

class BusinessSeeder extends Seeder
{
    public function run(): void
    {
        // Crear país
        $country = Country::firstOrCreate(['name' => 'Colombia']);

        // Crear ciudad
        $city = City::firstOrCreate(['name' => 'Yopal', 'country_id' => $country->country_id]);

        // Crear categorías
        $categories = [
            'Restaurantes' => Category::firstOrCreate(['name' => 'Restaurantes'], ['icon' => 'fa-utensils', 'status' => true]),
            'Cafeterías'   => Category::firstOrCreate(['name' => 'Cafeterías'], ['icon' => 'fa-coffee', 'status' => true]),
            'Tiendas'      => Category::firstOrCreate(['name' => 'Tiendas'], ['icon' => 'fa-store', 'status' => true]),
        ];

        // Lista de negocios
        $businesses = [
            [
                'name' => 'Restaurante El Buen Sabor',
                'category' => $categories['Restaurantes'],
                'description' => 'Restaurante familiar con comida tradicional mexicana.',
                'address' => 'Calle Principal 123',
                'phone1' => '+57 320 1234567',
                'email' => 'contacto@buensabor.com',
                'status' => 'approved',
                'premium' => true,
                'schedule' => [
                    ['day' => 'Lunes', 'open' => '06:00', 'close' => '22:00'],
                    ['day' => 'Martes', 'open' => '06:00', 'close' => '22:00'],
                ],
                'social_media' => [
                    ['url' => 'https://facebook.com/buensabor', 'platform' => 'facebook'],
                    ['url' => 'https://instagram.com/buensabor', 'platform' => 'instagram'],
                ],
            ],
            [
                'name' => 'Cafetería La Esquina',
                'category' => $categories['Cafeterías'],
                'description' => 'Cafetería acogedora con café orgánico.',
                'address' => 'Carrera 45 #10-23',
                'phone1' => '+57 320 7654321',
                'email' => 'hola@laesquina.com',
                'status' => 'approved',
                'premium' => false,
                'schedule' => [
                    ['day' => 'Lunes', 'open' => '07:00', 'close' => '20:00'],
                    ['day' => 'Martes', 'open' => '07:00', 'close' => '20:00'],
                ],
                'social_media' => [
                    ['url' => 'https://facebook.com/laesquina', 'platform' => 'facebook'],
                ],
            ],
            [
                'name' => 'Tienda Verde',
                'category' => $categories['Tiendas'],
                'description' => 'Productos ecológicos y sostenibles.',
                'address' => 'Av. Central 55',
                'phone1' => '+57 311 9876543',
                'email' => 'info@tiendaverde.com',
                'status' => 'approved',
                'premium' => false,
                'schedule' => [
                    ['day' => 'Lunes', 'open' => '08:00', 'close' => '18:00'],
                    ['day' => 'Martes', 'open' => '08:00', 'close' => '18:00'],
                ],
                'social_media' => [
                    ['url' => 'https://instagram.com/tiendaverde', 'platform' => 'instagram'],
                ],
            ],
            [
                'name' => 'Restaurante Mar y Tierra',
                'category' => $categories['Restaurantes'],
                'description' => 'Especialidades de mariscos y carnes.',
                'address' => 'Calle 50 #5-12',
                'phone1' => '+57 315 1122334',
                'email' => 'reservas@marytierra.com',
                'status' => 'approved',
                'premium' => true,
                'schedule' => [
                    ['day' => 'Miércoles', 'open' => '12:00', 'close' => '23:00'],
                    ['day' => 'Jueves', 'open' => '12:00', 'close' => '23:00'],
                ],
                'social_media' => [
                    ['url' => 'https://facebook.com/marytierra', 'platform' => 'facebook'],
                    ['url' => 'https://instagram.com/marytierra', 'platform' => 'instagram'],
                ],
            ],
            [
                'name' => 'Cafetería del Parque',
                'category' => $categories['Cafeterías'],
                'description' => 'Café, pasteles y un ambiente relajante.',
                'address' => 'Parque Central',
                'phone1' => '+57 317 4455667',
                'email' => 'contacto@cafedelparque.com',
                'status' => 'approved',
                'premium' => false,
                'schedule' => [
                    ['day' => 'Viernes', 'open' => '07:00', 'close' => '19:00'],
                    ['day' => 'Sábado', 'open' => '07:00', 'close' => '19:00'],
                ],
                'social_media' => [
                    ['url' => 'https://facebook.com/cafedelparque', 'platform' => 'facebook'],
                    ['url' => 'https://twitter.com/cafedelparque', 'platform' => 'x'],
                ],
            ],
        ];

        // Guardar los negocios
        foreach ($businesses as $b) {
            Business::create([
                'name'        => $b['name'],
                'category_id' => $b['category']->category_id,
                'city_id'     => $city->city_id,
                'country_id'  => $country->country_id,
                'description' => $b['description'],
                'address'     => $b['address'],
                'phone1'      => $b['phone1'],
                'email'       => $b['email'],
                'status'      => $b['status'],
                'premium'     => $b['premium'],
                'schedule'    => $b['schedule'],
                'social_media'=> $b['social_media'],
            ]);
        }
    }
}
