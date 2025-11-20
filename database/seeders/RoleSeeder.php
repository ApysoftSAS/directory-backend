<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
 public function run(): void
    {
        $roles = [
            [
                'name' => 'Admin',
                'description' => 'Administrator',
                'active' => true,
            ],
            [
                'name' => 'Business',
                'description' => 'Negocios',
                'active' => true,
            ],
            [
                'name' => 'Register_Business',
                'description' => 'Registrador de Negocios',
                'active' => true,
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}