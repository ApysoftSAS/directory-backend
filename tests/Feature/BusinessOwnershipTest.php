<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * El rol Business abre la puerta; la policy decide sobre que registro concreto
 * puede actuar. Sin este segundo control, cualquier negocio autenticado podria
 * editar el negocio de otro pasando su business_id.
 */
class BusinessOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $roleName): User
    {
        $user = User::create([
            'name'     => 'Duenio '.Str::random(5),
            'email'    => Str::random(10).'@ubiky.test',
            'password' => 'password123',
            'status'   => 'active',
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName],
            ['description' => $roleName, 'active' => true]
        );

        UserRole::create([
            'user_role_id' => (string) Str::uuid(),
            'user_id'      => $user->user_id,
            'role_id'      => $role->role_id,
        ]);

        return $user->fresh();
    }

    private function makeBusiness(?User $owner = null): Business
    {
        $country = Country::create(['name' => 'Colombia '.Str::random(4)]);
        $city    = City::create(['name' => 'Yopal '.Str::random(4), 'country_id' => $country->country_id]);
        $category = Category::create(['name' => 'Comida '.Str::random(4)]);

        return Business::create([
            'business_id'   => (string) Str::uuid(),
            'owner_user_id' => $owner?->user_id,
            'category_id'   => $category->category_id,
            'city_id'       => $city->city_id,
            'country_id'    => $country->country_id,
            'name'          => 'Negocio '.Str::random(5),
            'email'         => Str::random(8).'@negocio.test',
            'status'        => 'approved',
        ]);
    }

    private function asUser(User $user): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($user)];
    }

    public function test_el_duenio_puede_editar_su_negocio(): void
    {
        $owner = $this->makeUser('Business');
        $business = $this->makeBusiness($owner);

        $this->putJson(
            '/api/businesses/'.$business->business_id,
            ['name' => 'Nombre actualizado'],
            $this->asUser($owner)
        )->assertSuccessful();
    }

    public function test_un_negocio_no_puede_editar_el_negocio_de_otro(): void
    {
        $owner = $this->makeUser('Business');
        $intruso = $this->makeUser('Business');

        $business = $this->makeBusiness($owner);

        $this->putJson(
            '/api/businesses/'.$business->business_id,
            ['name' => 'Secuestrado'],
            $this->asUser($intruso)
        )->assertStatus(403);
    }

    public function test_un_negocio_sin_duenio_no_es_editable_por_cualquiera(): void
    {
        // Negocios historicos sin owner_user_id: el backfill no los enlazo y
        // quedan pendientes de asignacion manual. Nadie con rol Business debe
        // poder tomarlos.
        $intruso = $this->makeUser('Business');
        $business = $this->makeBusiness(null);

        $this->putJson(
            '/api/businesses/'.$business->business_id,
            ['name' => 'Adoptado'],
            $this->asUser($intruso)
        )->assertStatus(403);
    }

    public function test_el_admin_puede_editar_cualquier_negocio(): void
    {
        $owner = $this->makeUser('Business');
        $admin = $this->makeUser('Admin');

        $business = $this->makeBusiness($owner);

        $this->putJson(
            '/api/businesses/'.$business->business_id,
            ['name' => 'Corregido por soporte'],
            $this->asUser($admin)
        )->assertSuccessful();
    }

    public function test_un_negocio_no_puede_destacarse_a_si_mismo(): void
    {
        $owner = $this->makeUser('Business');
        $business = $this->makeBusiness($owner);

        $this->postJson(
            '/api/business/'.$business->business_id.'/stand-out',
            [],
            $this->asUser($owner)
        )->assertStatus(403);
    }

    public function test_un_negocio_no_puede_marcarse_premium_a_si_mismo(): void
    {
        $owner = $this->makeUser('Business');
        $business = $this->makeBusiness($owner);

        $this->postJson(
            '/api/business/'.$business->business_id.'/premium',
            [],
            $this->asUser($owner)
        )->assertStatus(403);
    }
}
