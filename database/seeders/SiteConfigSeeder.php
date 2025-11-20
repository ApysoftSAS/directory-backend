<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SiteConfig;
use App\Models\Country;
use App\Models\City;

class SiteConfigSeeder extends Seeder
{
    public function run(): void
    {
  
        SiteConfig::create([
            'name' => 'LocalPoint',
            'logo' => '',
            'primary_color' => '#2563eb',
            'secondary_color' => '#f59e0b',
            'accent_color' => '#10b981',
            'background_color' => '#f3f4f6',
            'text_color' => '#1f2937',
            'whatsapp_number' => '+5215512345678',
            'active' => true,
        ]);
    }
}
