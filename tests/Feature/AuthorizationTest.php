<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * Verifica que cada grupo de rutas exija el rol correcto.
 *
 * Estos tests son el criterio de aceptacion de la Fase 0: si alguno falla,
 * hay un endpoint accesible por quien no deberia.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(?string $roleName = null): User
    {
        $user = User::create([
            'name'     => 'Usuario '.Str::random(5),
            'email'    => Str::random(10).'@ubiky.test',
            'password' => 'password123',
            'status'   => 'active',
        ]);

        if ($roleName !== null) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                ['description' => $roleName, 'active' => true]
            );

            UserRole::create([
                'user_role_id' => (string) Str::uuid(),
                'user_id'      => $user->user_id,
                'role_id'      => $role->role_id,
            ]);
        }

        return $user->fresh();
    }

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    private function asUser(User $user): array
    {
        return ['Authorization' => 'Bearer '.$this->tokenFor($user)];
    }

    /**
     * Rutas administrativas y el rol minimo que exigen.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function adminRoutes(): array
    {
        return [
            'listar usuarios'      => ['get', '/api/users', 'Admin'],
            'listar planes admin'  => ['get', '/api/dashboard/plans', 'Admin'],
            'metricas generales'   => ['get', '/api/dashboard/stats', 'Admin'],
            'metricas premium'     => ['get', '/api/dashboard/stats/premium', 'Admin'],
            'configuracion sitio'  => ['get', '/api/site-configs', 'Admin'],
        ];
    }

    // ---------------------------------------------------------------------
    // Sin token
    // ---------------------------------------------------------------------

    /**
     * @dataProvider adminRoutes
     */
    public function test_rutas_administrativas_rechazan_peticiones_sin_token(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertStatus(401);
    }

    public function test_crear_un_plan_sin_token_es_rechazado(): void
    {
        // Esta era la ruta que quedaba fuera de todo grupo: permitia crear y
        // modificar planes y precios sin autenticacion.
        $this->postJson('/api/dashboard/plans', [
            'name'          => 'Plan pirata',
            'price'         => 0,
            'duration_days' => 30,
        ])->assertStatus(401);
    }

    public function test_borrar_un_plan_sin_token_es_rechazado(): void
    {
        $this->deleteJson('/api/dashboard/plans/'.Str::uuid())->assertStatus(401);
    }

    // ---------------------------------------------------------------------
    // Con token, rol insuficiente
    // ---------------------------------------------------------------------

    /**
     * @dataProvider adminRoutes
     */
    public function test_un_negocio_no_accede_a_rutas_administrativas(string $method, string $uri): void
    {
        $business = $this->makeUser('Business');

        $this->json($method, $uri, [], $this->asUser($business))
            ->assertStatus(403);
    }

    public function test_un_usuario_sin_roles_no_accede_a_rutas_administrativas(): void
    {
        $user = $this->makeUser();

        $this->getJson('/api/users', $this->asUser($user))
            ->assertStatus(403);
    }

    public function test_un_negocio_no_puede_aprobar_registros(): void
    {
        $business = $this->makeUser('Business');

        $this->postJson(
            '/api/pre-register-business/'.Str::uuid().'/approve',
            [],
            $this->asUser($business)
        )->assertStatus(403);
    }

    public function test_un_registrador_no_accede_a_la_gestion_de_usuarios(): void
    {
        $registrar = $this->makeUser('Register_Business');

        $this->getJson('/api/users', $this->asUser($registrar))
            ->assertStatus(403);
    }

    public function test_un_registrador_no_puede_modificar_planes(): void
    {
        $registrar = $this->makeUser('Register_Business');

        $this->postJson('/api/dashboard/plans', [
            'name'          => 'Plan nuevo',
            'price'         => 1000,
            'duration_days' => 30,
        ], $this->asUser($registrar))->assertStatus(403);
    }

    // ---------------------------------------------------------------------
    // Con token, rol correcto
    // ---------------------------------------------------------------------

    public function test_el_admin_accede_a_la_gestion_de_usuarios(): void
    {
        $admin = $this->makeUser('Admin');

        $this->getJson('/api/users', $this->asUser($admin))
            ->assertSuccessful();
    }

    public function test_el_registrador_accede_a_los_preregistros(): void
    {
        $registrar = $this->makeUser('Register_Business');

        $this->getJson('/api/preregister-businesses', $this->asUser($registrar))
            ->assertSuccessful();
    }

    public function test_cualquier_autenticado_consulta_su_propio_perfil(): void
    {
        $business = $this->makeUser('Business');

        $this->getJson('/api/me', $this->asUser($business))
            ->assertSuccessful();
    }

    // ---------------------------------------------------------------------
    // Rutas publicas
    // ---------------------------------------------------------------------

    public function test_el_directorio_publico_sigue_abierto(): void
    {
        $this->getJson('/api/categories')->assertSuccessful();
        $this->getJson('/api/countries')->assertSuccessful();
        $this->getJson('/api/business/paginated')->assertSuccessful();
    }

    public function test_los_planes_publicos_son_de_solo_lectura(): void
    {
        $this->getJson('/api/plans')->assertSuccessful();
    }
}
