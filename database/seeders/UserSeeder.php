<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin123'),
            'status' => 'active',
            'failed_attempts' => 0,
            'locked_until' => null,
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Usuario de Prueba',
            'email' => 'user@example.com',
            'password' => Hash::make('user123'),
            'status' => 'active',
            'failed_attempts' => 0,
            'locked_until' => null,
            'email_verified_at' => now(),
        ]);
    }
}
