<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\BannerSite;

class BannerSiteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
            BannerSite::create([
            'banner_site_id' => Str::uuid(),
            'url' => 'https://images.unsplash.com/',
            'businessName' => 'Restaurante El Buen Sabor',
            'title' => '¡30% OFF en Menú Ejecutivo!',
            'description' => 'Disfruta de nuestros platillos especiales con un descuento increíble. Válido de lunes a viernes.',
            'imageUrl' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=1200&h=400&fit=crop',
            'link' => '/negocio/1',
            'type' => 'mobile',
            'active' => true,
            'startDate' => '2025-10-20',
            'endDate' => '2025-12-31',
            'priority' => 1,
            'tag' => 'Desarrollo',
            'location' => ['home', 'category'],
        ]);
    }
}
