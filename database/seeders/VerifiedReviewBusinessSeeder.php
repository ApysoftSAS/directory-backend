<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VerifiedReviewBusiness;
use App\Models\Business;

class VerifiedReviewBusinessSeeder extends Seeder
{
    public function run()
    {
        $businesses = Business::all();

        if ($businesses->isEmpty()) {
            $this->command->warn('⚠️ No hay negocios en la base de datos. Crea algunos antes de ejecutar este seeder.');
            return;
        }

        foreach ($businesses as $business) {
            VerifiedReviewBusiness::create([
                'business_id' => $business->business_id,
                'user_name' => 'Juan Pérez',
                'user_email' => 'juan.perez@example.com',
                'rating' => rand(4, 5),
                'comment' => 'Excelente servicio, muy recomendable.',
                'verified' => true,
                'approved' => true,
                'response' => [
                    'admin' => 'Gracias por tu comentario, ¡nos alegra tu satisfacción!'
                ],
            ]);

            VerifiedReviewBusiness::create([
                'business_id' => $business->business_id,
                'user_name' => 'Ana Gómez',
                'user_email' => 'ana.gomez@example.com',
                'rating' => rand(2, 4),
                'comment' => 'Podría mejorar un poco la atención.',
                'verified' => false,
                'approved' => false,
                'response' => null,
            ]);
        }

        $this->command->info('✅ Reviews creados exitosamente para todos los negocios.');
    }
}
