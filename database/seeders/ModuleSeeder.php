<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Module;

class ModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = [
            [
                'name' => 'Index',
                'url' => '/',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'negocios',
                'url' => '/business',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'categorias',
                'url' => '/categories',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'Regístra Tu Negocio',
                'url' => '/register-business',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'Hazte Premium',
                'url' => '/go-premium',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'Suscríbete',
                'url' => '/subscribe',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'Login',
                'url' => '/login',
                'type' => 'public',
                'active' => true,
            ],
            [
                'name' => 'Overview',
                'url' => '/overview',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Aprobar',
                'url' => '/approve',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Premium',
                'url' => '/premium',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Usuarios',
                'url' => '/users',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Suscriptores',
                'url' => '/subscribers',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Landing Page',
                'url' => '/landing-page',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Categorías',
                'url' => '/categories',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Popups',
                'url' => '/popups',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Paises',
                'url' => '/countries',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Descuentos',
                'url' => '/discounts',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Analítica',
                'url' => '/analytics',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Promociones',
                'url' => '/promotions',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Opiniones',
                'url' => '/opinions',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Perfil',
                'url' => '/profile',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Sedes',
                'url' => '/locations',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Seo',
                'url' => '/seo',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Banners',
                'url' => '/banners',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Dashboard del Registrador',
                'url' => '/dashboard-registrador',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Dashboard Administrador',
                'url' => '/dashboard-administrador',
                'type' => 'private',
                'active' => true,
            ],
            [
                'name' => 'Dashboard Cliente',
                'url' => '/dashboard-cliente',
                'type' => 'private',
                'active' => true,
            ],
        ];

        foreach ($modules as $module) {
            Module::create($module);
        }
    }
}
