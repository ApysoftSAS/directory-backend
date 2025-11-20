<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\UserRole;
use App\Models\User;
use App\Models\Role;

class UserRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtenemos algunos usuarios y roles existentes
        $users = User::take(3)->get();
        $roles = Role::take(3)->get();

        // Verificamos que existan datos previos
        if ($users->isEmpty() || $roles->isEmpty()) {
            $this->command->warn('⚠️ No hay usuarios o roles en la base de datos. Ejecuta primero sus seeders.');
            return;
        }

        // Asignar roles a los usuarios (por ejemplo, el primero como admin, etc.)
        foreach ($users as $index => $user) {
            UserRole::create([
                'user_role_id' => (string) Str::uuid(),
                'user_id' => $user->user_id,
                'role_id' => $roles[$index % $roles->count()]->role_id,
            ]);
        }

        $this->command->info('✅ UserRoleSeeder completado correctamente.');
    }
}
