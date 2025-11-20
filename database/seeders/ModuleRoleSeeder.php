<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Module;
use App\Models\Role;
use App\Models\ModuleRole;
use Illuminate\Support\Facades\DB;

class ModuleRoleSeeder extends Seeder
{
    public function run(): void
    {
        // Limpiar la tabla correcta
        DB::table('modules_roles')->truncate();

        // Roles
        $admin     = Role::where('name', 'Admin')->first();
        $business  = Role::where('name', 'Business')->first();
        $register  = Role::where('name', 'Register_Business')->first();

        // Módulos
        $modules = Module::all();

        foreach ($modules as $module) {

            // ADMIN -> acceso total
            if ($admin) {
                ModuleRole::create([
                    'module_id' => $module->module_id,
                    'role_id'   => $admin->role_id,
                    'active'    => true,
                ]);
            }

            // BUSINESS -> módulos privados específicos
            if ($business && in_array($module->url, [
                '/dashboard-cliente',
                '/premium',
                '/profile',
                '/opinions',
                '/locations',
            ])) {
                ModuleRole::create([
                    'module_id' => $module->module_id,
                    'role_id'   => $business->role_id,
                    'active'    => true,
                ]);
            }

            // REGISTER BUSINESS -> módulos específicos
            if ($register && in_array($module->url, [
                '/approve',
                '/register-business',
                '/dashboard-registrador',
            ])) {
                ModuleRole::create([
                    'module_id' => $module->module_id,
                    'role_id'   => $register->role_id,
                    'active'    => true,
                ]);
            }
        }
    }
}
