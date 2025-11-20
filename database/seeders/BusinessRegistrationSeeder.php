<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BusinessRegistrationSeeder extends Seeder
{
 /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ✅ Asegúrate de que existan categorías, ciudades y países antes
        $categoryId = DB::table('categories')->value('category_id');
        $cityId = DB::table('cities')->value('city_id');
        $countryId = DB::table('countries')->value('country_id');

        // Si no existen datos, creamos algunos de prueba
        if (!$categoryId) {
            $categoryId = Str::uuid();
            DB::table('categories')->insert([
                'category_id' => $categoryId,
                'name' => 'Comercio General',
                'description' => 'Categoría de prueba para registros comerciales',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!$countryId) {
            $countryId = Str::uuid();
            DB::table('countries')->insert([
                'country_id' => $countryId,
                'name' => 'Colombia',
                'code' => 'CO',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!$cityId) {
            $cityId = Str::uuid();
            DB::table('cities')->insert([
                'city_id' => $cityId,
                'country_id' => $countryId,
                'name' => 'Yopal',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ✅ Ahora insertamos los registros de negocios
        DB::table('business_registrations')->insert([
            [
                'business_registrationsid' => Str::uuid(),
                'category_id' => $categoryId,
                'name' => 'Apysoft S.A.S.',
                'category' => 'Tecnología',
                'description' => 'Empresa dedicada al desarrollo de software y soluciones digitales.',
                'address' => 'Calle 10 # 15-25, Yopal',
                'city_id' => $cityId,
                'country_id' => $countryId,
                'phone1' => '+57 3101234567',
                'email' => 'contacto@apysoft.co',
                'website' => 'https://apysoft.co',
                'logo' => 'apysoft-logo.png',
                'images' => json_encode(['apysoft1.jpg', 'apysoft2.jpg']),
                'status' => 'approved',
                'schedule' => 'Lunes a Viernes: 8:00 AM - 6:00 PM',
                'social_media' => json_encode([
                    'facebook' => 'https://facebook.com/apysoft',
                    'instagram' => 'https://instagram.com/apysoft',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'business_registrationsid' => Str::uuid(),
                'category_id' => $categoryId,
                'name' => 'Vital IPS Arauca SAS',
                'category' => 'Salud',
                'description' => 'Centro médico especializado en atención integral a pacientes.',
                'address' => 'Carrera 18 # 14-55, Arauca',
                'city_id' => $cityId,
                'country_id' => $countryId,
                'phone1' => '+57 3159876543',
                'email' => 'info@vitalips.com',
                'website' => 'https://vitalips.com',
                'logo' => 'vitalips-logo.png',
                'images' => json_encode(['vital1.jpg', 'vital2.jpg']),
                'status' => 'pending',
                'schedule' => 'Lunes a Sábado: 7:00 AM - 5:00 PM',
                'social_media' => json_encode([
                    'facebook' => 'https://facebook.com/vitalips',
                    'instagram' => 'https://instagram.com/vitalips',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
