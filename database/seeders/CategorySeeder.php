<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
public function run(): void
    {
        $categories = [
            ['name' => 'Restaurantes', 'icon' => 'utensils', 'status' => 1],
            ['name' => 'Salud', 'icon' => 'heart-pulse', 'status' => 1],
            ['name' => 'Educación', 'icon' => 'graduation-cap', 'status' => 1],
            ['name' => 'Tecnología', 'icon' => 'laptop', 'status' => 1],
            ['name' => 'Construcción', 'icon' => 'hammer', 'status' => 1],
            ['name' => 'Turismo', 'icon' => 'plane', 'status' => 1],
            ['name' => 'Deportes', 'icon' => 'football', 'status' => 1],
            ['name' => 'Moda', 'icon' => 'tshirt', 'status' => 1],
            ['name' => 'Hogar', 'icon' => 'home', 'status' => 1],
            ['name' => 'Finanzas', 'icon' => 'wallet', 'status' => 1],
            ['name' => 'Entretenimiento', 'icon' => 'film', 'status' => 1],
            ['name' => 'Transporte', 'icon' => 'bus', 'status' => 1],
            ['name' => 'Alimentos y bebidas', 'icon' => 'hamburger', 'status' => 1],
            ['name' => 'Salones de belleza', 'icon' => 'spa', 'status' => 1],
            ['name' => 'Centros deportivos', 'icon' => 'running', 'status' => 1],
            ['name' => 'Salones de eventos', 'icon' => 'glass-cheers', 'status' => 1],
            ['name' => 'Gimnasios', 'icon' => 'dumbbell', 'status' => 1],
            ['name' => 'Centros médicos', 'icon' => 'hospital', 'status' => 1],
            ['name' => 'Tiendas de ropa', 'icon' => 'shopping-bag', 'status' => 1],
            ['name' => 'Supermercados', 'icon' => 'shopping-cart', 'status' => 1],
            ['name' => 'Cafeterías', 'icon' => 'coffee', 'status' => 1],
            ['name' => 'Hoteles', 'icon' => 'bed', 'status' => 1],
            ['name' => 'Agencias de viajes', 'icon' => 'map-marked-alt', 'status' => 1],
            ['name' => 'Servicios financieros', 'icon' => 'piggy-bank', 'status' => 1],
            ['name' => 'Servicios de limpieza', 'icon' => 'broom', 'status' => 1],
            ['name' => 'Servicios de mensajería', 'icon' => 'envelope', 'status' => 1],
            ['name' => 'Servicios de seguridad', 'icon' => 'shield-alt', 'status' => 1],
            ['name' => 'Servicios de mantenimiento', 'icon' => 'wrench', 'status' => 1],
            ['name' => 'Servicios de jardinería', 'icon' => 'seedling', 'status' => 1],
            ['name' => 'Servicios de reparación', 'icon' => 'cog', 'status' => 1],
            ['name' => 'Servicios de eventos', 'icon' => 'calendar-alt', 'status' => 1],
            ['name' => 'Servicios fotográficos', 'icon' => 'camera-retro', 'status' => 1],
            ['name' => 'Servicios de belleza', 'icon' => 'magic', 'status' => 1],
            ['name' => 'Servicios automotrices', 'icon' => 'car-side', 'status' => 1],
            ['name' => 'Servicios legales', 'icon' => 'gavel', 'status' => 1],
            ['name' => 'Cocina internacional', 'icon' => 'globe', 'status' => 1],
            ['name' => 'Comida rápida', 'icon' => 'hotdog', 'status' => 1],
            ['name' => 'Postres y repostería', 'icon' => 'birthday-cake', 'status' => 1],  
            ['name' => 'Nutrición y dietética', 'icon' => 'apple-alt', 'status' => 1],
            ['name' => 'Jardinería', 'icon' => 'leaf', 'status' => 1],
            ['name' => 'Reparaciones del hogar', 'icon' => 'tools', 'status' => 1],
            ['name' => 'Eventos y bodas', 'icon' => 'ring', 'status' => 1],
            ['name' => 'Fotografía', 'icon' => 'camera', 'status' => 1],
            ['name' => 'Belleza', 'icon' => 'scissors', 'status' => 1],
            ['name' => 'Automotriz', 'icon' => 'car', 'status' => 1],
            ['name' => 'Legal', 'icon' => 'scale', 'status' => 1],
        ];


        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
