<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CategoriesInteractions;
use App\Models\Category;

class CategoriesInteractionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::all();

        foreach ($categories as $category) {
            CategoriesInteractions::create([
                'category_id' => $category->category_id,
                'count'       => rand(5, 2000), 
            ]);
        }
    }
}
