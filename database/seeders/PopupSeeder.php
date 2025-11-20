<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Popup;
use Illuminate\Support\Str;
use Carbon\Carbon;

class PopupSeeder extends Seeder
{
    public function run(): void
    {
        $popups = [
            [
                'title' => 'Promoción de verano',
                'image' => 'banners/summer-sale.jpg',
                'link' => 'https://example.com/verano',
                'start_date' => Carbon::now(),
                'end_date' => Carbon::now()->addDays(30),
                'frequency' => 'daily',
                'active' => true,
            ],
            [
                'title' => 'Black Friday',
                'image' => 'banners/black-friday.jpg',
                'link' => 'https://example.com/black-friday',
                'start_date' => Carbon::now()->addDays(10),
                'end_date' => Carbon::now()->addDays(40),
                'frequency' => 'once',
                'active' => true,
            ],
            [
                'title' => 'Nuevo lanzamiento',
                'image' => 'banners/new-product.jpg',
                'link' => 'https://example.com/lanzamiento',
                'start_date' => Carbon::now()->subDays(5),
                'end_date' => Carbon::now()->addDays(15),
                'frequency' => 'weekly',
                'active' => false,
            ],
        ];

        foreach ($popups as $popup) {
            Popup::create(array_merge($popup, [
                'id' => (string) Str::uuid(), // 🔥 Genera UUID manualmente
            ]));
        }
    }
}
