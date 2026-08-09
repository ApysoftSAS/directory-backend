<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Plans;
use App\Models\PlanDetail;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        // Insertar planes
        $plans = [
            [
                'plan_id' => Str::uuid(),
                'name' => 'Básico',
                'price' => 0,
                'tax_percentage' => 0,
                'tax_included' => false,
                'duration_days' => 30,
                'featured' => false,
                'visible' => false,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'plan_id' => Str::uuid(),
                'name' => 'Gold',
                'price' => 30000,
                'tax_percentage' => 19,
                'tax_included' => false,
                'duration_days' => 30,
                'featured' => false,
                'visible' => true,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'plan_id' => Str::uuid(),
                'name' => 'Premium',
                'price' => 50000,
                'tax_percentage' => 19,
                'tax_included' => false,
                'duration_days' => 30,
                'featured' => true,
                'visible' => true,
                'status' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        Plans::insert($plans);

        // Traer planes recién creados
        $basic = Plans::where('name', 'Básico')->first();
        $gold = Plans::where('name', 'Gold')->first();
        $premium = Plans::where('name', 'Premium')->first();

        // Detalles Básico
        $basicFeatures = [
            ['feature_name' => 'Listado básico', 'description' => 'Listado de productos básico', 'status' => true],
            ['feature_name' => '1 sede', 'description' => 'Acceso a una sede', 'status' => true],
            ['feature_name' => 'Sin promociones', 'description' => 'No incluye promociones', 'status' => true],
            ['feature_name' => 'Estadísticas básicas', 'description' => 'Estadísticas limitadas', 'status' => true],
            ['feature_name' => 'Posición destacada', 'description' => 'No disponible', 'status' => false],
            ['feature_name' => 'Múltiples ubicaciones', 'description' => 'No disponible', 'status' => false],
            ['feature_name' => 'Soporte prioritario', 'description' => 'No disponible', 'status' => false],
        ];

        foreach ($basicFeatures as $feature) {
            PlanDetail::insert([
                'plan_details_id' => Str::uuid(),
                'plan_id' => $basic->plan_id,
                'feature_name' => $feature['feature_name'],
                'description' => $feature['description'],
                'status' => $feature['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Detalles Gold
        $goldFeatures = [
            ['feature_name' => 'Perfil destacado', 'description' => 'Perfil resaltado en listados', 'status' => true],
            ['feature_name' => 'Sedes ilimitadas', 'description' => 'Agregar múltiples sedes', 'status' => true],
            ['feature_name' => 'Promociones ilimitadas', 'description' => 'Agregar promociones ilimitadas', 'status' => true],
            ['feature_name' => 'Estadísticas avanzadas', 'description' => 'Acceso a estadísticas completas', 'status' => true],
            ['feature_name' => 'Posición destacada', 'description' => 'No disponible', 'status' => false],
            ['feature_name' => 'Múltiples ubicaciones', 'description' => 'No disponible', 'status' => false],
            ['feature_name' => 'Soporte prioritario', 'description' => 'No disponible', 'status' => false],
        ];

        foreach ($basicFeatures as $feature) {
            PlanDetail::insert([
                'plan_details_id' => Str::uuid(),
                'plan_id' => $gold->plan_id,
                'feature_name' => $feature['feature_name'],
                'description' => $feature['description'],
                'status' => $feature['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Detalles Premium
        $premiumFeatures = [
            ['feature_name' => 'Perfil destacado', 'description' => 'Perfil resaltado en listados', 'status' => true],
            ['feature_name' => 'Sedes ilimitadas', 'description' => 'Agregar múltiples sedes', 'status' => true],
            ['feature_name' => 'Promociones ilimitadas', 'description' => 'Agregar promociones ilimitadas', 'status' => true],
            ['feature_name' => 'Estadísticas avanzadas', 'description' => 'Acceso a estadísticas completas', 'status' => true],
            ['feature_name' => 'Gestión de reseñas', 'description' => 'Administrar reseñas de clientes', 'status' => true],
            ['feature_name' => 'Banners publicitarios', 'description' => 'Agregar banners de publicidad', 'status' => true],
            ['feature_name' => 'SEO optimizado', 'description' => 'Optimización SEO incluida', 'status' => true],
            ['feature_name' => 'Soporte prioritario', 'description' => 'Soporte técnico prioritario', 'status' => true],
        ];

        foreach ($premiumFeatures as $feature) {
            PlanDetail::insert([
                'plan_details_id' => Str::uuid(),
                'plan_id' => $premium->plan_id,
                'feature_name' => $feature['feature_name'],
                'description' => $feature['description'],
                'status' => $feature['status'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
