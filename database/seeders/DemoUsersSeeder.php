<?php

namespace Database\Seeders;

use App\Models\AppUser;
use App\Models\AppUserConsent;
use App\Models\AppUserPreference;
use App\Models\BranchValidator;
use App\Models\Business;
use App\Models\BusinessBranches;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Favorite;
use App\Models\Module;
use App\Models\ModuleRole;
use App\Models\Plans;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo completa del sistema con todos los roles y asociaciones reales.
 *
 * Contraseña universal: password123
 *
 * Ejecutar: php artisan db:seed --class=DemoUsersSeeder
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        // ── Catálogos base ──
        $country = Country::firstOrCreate(['name' => 'Colombia']);
        $city = City::firstOrCreate(['name' => 'Yopal'], ['country_id' => $country->country_id]);
        $city2 = City::firstOrCreate(['name' => 'Bogotá'], ['country_id' => $country->country_id]);

        $catRestaurantes = Category::firstOrCreate(['name' => 'Restaurantes']);
        $catBelleza = Category::firstOrCreate(['name' => 'Belleza y Spa']);
        $catDeportes = Category::firstOrCreate(['name' => 'Deportes']);

        // ── Roles ──
        $adminRole = Role::firstOrCreate(['name' => 'Admin'], ['description' => 'Administrador de plataforma', 'active' => true]);
        $businessRole = Role::firstOrCreate(['name' => 'Business'], ['description' => 'Propietario de negocio', 'active' => true]);
        $registerRole = Role::firstOrCreate(['name' => 'Register_Business'], ['description' => 'Registrador de negocios', 'active' => true]);

        // ── Asegurar que los módulos están asignados a los roles ──
        $this->ensureModuleRoles($adminRole, $businessRole, $registerRole);

        // ── Planes ──
        $planFree = Plans::firstOrCreate(['code' => 'free'], [
            'plan_id' => (string) Str::uuid(), 'name' => 'Free', 'price' => 0,
            'duration_days' => 30, 'status' => true, 'max_branches' => 1,
            'max_active_coupons' => 5, 'max_notified_users' => 200,
            'max_validators_per_branch' => 1, 'allows_email_channel' => false,
            'allows_web_push' => false,
        ]);

        $planPro = Plans::firstOrCreate(['code' => 'pro'], [
            'plan_id' => (string) Str::uuid(), 'name' => 'Pro', 'price' => 30000,
            'duration_days' => 30, 'status' => true, 'max_branches' => 3,
            'max_active_coupons' => 100, 'max_notified_users' => 600,
            'max_validators_per_branch' => 3, 'allows_email_channel' => true,
            'allows_web_push' => true, 'allows_featured_profile' => true,
            'allows_seo' => true, 'banners_per_week' => 1, 'promo_ads_per_month' => 5,
        ]);

        $planProMax = Plans::firstOrCreate(['code' => 'pro_max'], [
            'plan_id' => (string) Str::uuid(), 'name' => 'Pro Max', 'price' => 50000,
            'duration_days' => 30, 'status' => true, 'max_branches' => 6,
            'max_active_coupons' => 500, 'max_notified_users' => 1000,
            'max_validators_per_branch' => 5, 'allows_email_channel' => true,
            'allows_web_push' => true, 'allows_featured_profile' => true,
            'allows_seo' => true, 'banners_per_week' => 2, 'promo_ads_per_month' => null,
        ]);

        // ════════════════════════════════════════════════════
        // 1. SUPER ADMIN
        // ════════════════════════════════════════════════════
        $admin = User::firstOrCreate(['email' => 'admin@ubiky.co'], [
            'name' => 'Super Admin Ubiky', 'password' => 'password123', 'status' => 'active',
        ]);
        UserRole::firstOrCreate(
            ['user_id' => $admin->user_id, 'role_id' => $adminRole->role_id],
            ['user_role_id' => (string) Str::uuid()]
        );

        // ════════════════════════════════════════════════════
        // 2. REGISTRADOR
        // ════════════════════════════════════════════════════
        $registrar = User::firstOrCreate(['email' => 'registrador@ubiky.co'], [
            'name' => 'María Registradora', 'password' => 'password123', 'status' => 'active',
        ]);
        UserRole::firstOrCreate(
            ['user_id' => $registrar->user_id, 'role_id' => $registerRole->role_id],
            ['user_role_id' => (string) Str::uuid()]
        );

        // ════════════════════════════════════════════════════
        // 3. NEGOCIO — Restaurante con Plan Pro
        // ════════════════════════════════════════════════════
        $owner = User::firstOrCreate(['email' => 'negocio@ubiky.co'], [
            'name' => 'Carlos Propietario', 'password' => 'password123', 'status' => 'active',
        ]);
        UserRole::firstOrCreate(
            ['user_id' => $owner->user_id, 'role_id' => $businessRole->role_id],
            ['user_role_id' => (string) Str::uuid()]
        );

        $business = Business::firstOrCreate(['email' => 'restaurante@demo.co'], [
            'business_id'   => (string) Str::uuid(),
            'owner_user_id' => $owner->user_id,
            'name'          => 'Restaurante El Buen Sabor',
            'category_id'   => $catRestaurantes->category_id,
            'city_id'       => $city->city_id,
            'country_id'    => $country->country_id,
            'description'   => 'Cocina casera llanera con los mejores cortes de carne. Ambiente familiar y terraza al aire libre.',
            'address'       => 'Calle 10 #15-30, Centro, Yopal',
            'phone1'        => '3001234567',
            'status'        => 'approved',
            'lat'           => 5.3375,
            'lng'           => -72.3956,
            'schedule'      => json_encode([
                'lunes_viernes' => '11:00 - 21:00',
                'sabado' => '11:00 - 22:00',
                'domingo' => '11:00 - 16:00',
            ]),
        ]);

        // Asegurar que owner_user_id esté asignado
        if (empty($business->owner_user_id)) {
            $business->forceFill(['owner_user_id' => $owner->user_id])->save();
        }

        // Suscripción Pro activa
        BusinessSubscriptions::firstOrCreate(
            ['business_id' => $business->business_id, 'active' => true],
            [
                'subscription_id' => (string) Str::uuid(),
                'plan_id'         => $planPro->plan_id,
                'starts_at'       => now()->subDays(5),
                'ends_at'         => now()->addDays(25),
                'status'          => 'active',
            ]
        );

        // 2 sucursales
        $branch1 = BusinessBranches::firstOrCreate(
            ['business_id' => $business->business_id, 'name' => 'Sede Centro'],
            [
                'business_branches_id' => (string) Str::uuid(),
                'city_id'    => $city->city_id,
                'country_id' => $country->country_id,
                'address'    => 'Calle 10 #15-30, Centro',
                'phone1'     => '3001234567',
                'lat'        => 5.3375,
                'lng'        => -72.3956,
            ]
        );

        $branch2 = BusinessBranches::firstOrCreate(
            ['business_id' => $business->business_id, 'name' => 'Sede Norte'],
            [
                'business_branches_id' => (string) Str::uuid(),
                'city_id'    => $city->city_id,
                'country_id' => $country->country_id,
                'address'    => 'Av. Marginal #42-15, Norte',
                'phone1'     => '3007654321',
                'lat'        => 5.3450,
                'lng'        => -72.3900,
            ]
        );

        // ════════════════════════════════════════════════════
        // 4. VALIDADORES (cajeros)
        // ════════════════════════════════════════════════════
        BranchValidator::firstOrCreate(['email' => 'cajero@ubiky.co'], [
            'branch_validator_id'  => (string) Str::uuid(),
            'business_id'          => $business->business_id,
            'business_branches_id' => $branch1->business_branches_id,
            'name'                 => 'Ana Cajera (Centro)',
            'password'             => 'password123',
            'active'               => true,
            'created_by'           => $owner->user_id,
        ]);

        BranchValidator::firstOrCreate(['email' => 'cajero2@ubiky.co'], [
            'branch_validator_id'  => (string) Str::uuid(),
            'business_id'          => $business->business_id,
            'business_branches_id' => $branch2->business_branches_id,
            'name'                 => 'Luis Cajero (Norte)',
            'password'             => 'password123',
            'active'               => true,
            'created_by'           => $owner->user_id,
        ]);

        // ════════════════════════════════════════════════════
        // 5. BONO DE EJEMPLO (ya publicado)
        // ════════════════════════════════════════════════════
        Coupon::firstOrCreate(['business_id' => $business->business_id, 'title' => '20% en almuerzos ejecutivos'], [
            'coupon_id'      => (string) Str::uuid(),
            'type'           => 'discount',
            'description'    => 'Válido de lunes a viernes en almuerzo ejecutivo. No acumulable con otras promociones.',
            'terms'          => 'Aplica solo para el menú ejecutivo. Una vez por persona.',
            'discount_type'  => 'percentage',
            'discount_value' => 20,
            'starts_at'      => now()->subDays(2),
            'ends_at'        => now()->addDays(28),
            'total_stock'    => 50,
            'max_per_user'   => 1,
            'applies_to_all_branches' => true,
            'status'         => 'active',
            'published_at'   => now()->subDays(2),
            'created_by'     => $owner->user_id,
        ]);

        // ════════════════════════════════════════════════════
        // 6. CONSUMIDORES
        // ════════════════════════════════════════════════════
        $consumer1 = $this->createConsumer(
            'Laura Consumidora', 'usuario@ubiky.co', '3109876543',
            $city, $country, [$catRestaurantes, $catBelleza], $business
        );

        $consumer2 = $this->createConsumer(
            'Pedro Usuario', 'pedro@ubiky.co', '3201112233',
            $city, $country, [$catDeportes, $catRestaurantes], null
        );

        // ════════════════════════════════════════════════════
        // RESUMEN
        // ════════════════════════════════════════════════════
        $this->command?->info('');
        $this->command?->info('╔═══════════════════════════════════════════════════════════════╗');
        $this->command?->info('║  DEMO COMPLETA CREADA — Contraseña universal: password123    ║');
        $this->command?->info('╠═══════════════════════════════════════════════════════════════╣');
        $this->command?->info('║                                                               ║');
        $this->command?->info('║  PANEL (login web con cifrado AES):                           ║');
        $this->command?->info('║    admin@ubiky.co         → SuperAdmin (todo el panel)         ║');
        $this->command?->info('║    registrador@ubiky.co   → Registrador (verificar negocios)   ║');
        $this->command?->info('║    negocio@ubiky.co       → Negocio (dashboard + bonos)        ║');
        $this->command?->info('║                                                               ║');
        $this->command?->info('║  VALIDADORES (POST /api/validator/login):                     ║');
        $this->command?->info('║    cajero@ubiky.co        → Sede Centro                       ║');
        $this->command?->info('║    cajero2@ubiky.co       → Sede Norte                        ║');
        $this->command?->info('║                                                               ║');
        $this->command?->info('║  CONSUMIDORES (POST /api/app/login):                          ║');
        $this->command?->info('║    usuario@ubiky.co       → Celular verificado, favorito       ║');
        $this->command?->info('║    pedro@ubiky.co         → Sin favoritos, otro perfil         ║');
        $this->command?->info('║                                                               ║');
        $this->command?->info('║  NEGOCIO: Restaurante El Buen Sabor (Plan Pro, 2 sedes)       ║');
        $this->command?->info('║  BONO: 20% en almuerzos ejecutivos (publicado)                ║');
        $this->command?->info('╚═══════════════════════════════════════════════════════════════╝');
    }

    private function createConsumer(
        string $name, string $email, string $phone,
        City $city, Country $country,
        array $categories, ?Business $favBusiness
    ): AppUser {
        $user = AppUser::firstOrCreate(['email' => $email], [
            'name'              => $name,
            'phone'             => $phone,
            'password'          => 'password123',
            'status'            => 'active',
            'city_id'           => $city->city_id,
            'country_id'        => $country->country_id,
            'phone_verified_at' => now(),
            'email_verified_at' => now(),
            'lat'               => 5.3380,
            'lng'               => -72.3950,
            'search_radius_km'  => 5,
        ]);

        AppUserPreference::firstOrCreate(['app_user_id' => $user->app_user_id], [
            'app_user_preference_id' => (string) Str::uuid(),
            'accepts_app_push' => true, 'accepts_email' => true,
            'accepts_web_push' => false, 'opted_out' => false,
        ]);

        // Categorías de interés
        $catIds = collect($categories)->pluck('category_id')->all();
        $user->categories()->syncWithoutDetaching($catIds);

        // Favorito
        if ($favBusiness) {
            Favorite::firstOrCreate([
                'app_user_id' => $user->app_user_id,
                'business_id' => $favBusiness->business_id,
            ], ['favorite_id' => (string) Str::uuid()]);
        }

        // Consentimiento
        AppUserConsent::firstOrCreate([
            'app_user_id' => $user->app_user_id,
            'channel'     => 'terms',
            'action'      => 'granted',
        ], [
            'app_user_consent_id' => (string) Str::uuid(),
            'terms_version' => config('security.terms_version', '2026-08'),
            'source' => 'demo_seeder',
        ]);

        return $user;
    }

    /**
     * Asegura que los módulos de dashboard están asignados a cada rol.
     * Sin esto, el JWT no incluye scopes y el frontend no sabe a qué
     * dashboard redirigir después del login.
     */
    private function ensureModuleRoles(Role $admin, Role $business, Role $register): void
    {
        $modules = Module::all();

        if ($modules->isEmpty()) {
            $this->command?->warn('No hay módulos en la base de datos. Ejecute ModuleSeeder primero.');
            return;
        }

        foreach ($modules as $module) {
            // Admin → todos los módulos
            ModuleRole::firstOrCreate(
                ['module_id' => $module->module_id, 'role_id' => $admin->role_id],
                ['active' => true]
            );

            // Business → sus módulos
            if (in_array($module->url, ['/dashboard-cliente', '/premium', '/profile', '/opinions', '/locations'])) {
                ModuleRole::firstOrCreate(
                    ['module_id' => $module->module_id, 'role_id' => $business->role_id],
                    ['active' => true]
                );
            }

            // Register_Business → sus módulos
            if (in_array($module->url, ['/approve', '/register-business', '/dashboard-registrador'])) {
                ModuleRole::firstOrCreate(
                    ['module_id' => $module->module_id, 'role_id' => $register->role_id],
                    ['active' => true]
                );
            }
        }
    }
}
