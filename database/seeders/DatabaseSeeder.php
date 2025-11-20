<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call([
            UserSeeder::class,
            CountrySeeder::class,
            CitySeeder::class,
            CategorySeeder::class,
            PopupSeeder::class,
            SiteConfigSeeder::class,
            ReviewSeeder::class,
            RoleSeeder::class,
            ModuleSeeder::class,
            ModuleRoleSeeder::class,
            UserRoleSeeder::class,
            TagsSeeder::class,
            BusinessSeeder::class,
            CategoriesInteractionSeeder::class,
           // BusinessRegistrationSeeder::class,
        ]);
    }
}
