<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\Country;
use App\Models\Plans;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class CouponLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private City $city;

    private Category $category;

    private User $owner;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country  = Country::create(['name' => 'Colombia']);
        $this->city     = City::create(['name' => 'Yopal', 'country_id' => $this->country->country_id]);
        $this->category = Category::create(['name' => 'Comida']);

        $this->owner = $this->makeUser('Business');
        $this->business = $this->makeBusiness($this->owner, $this->makePlan('pro', [
            'max_active_coupons' => 100,
            'max_branches'       => 3,
        ]));
    }

    // -----------------------------------------------------------------
    // Apoyo
    // -----------------------------------------------------------------

    private function makeUser(string $roleName): User
    {
        $user = User::create([
            'name'     => 'Usuario '.Str::random(4),
            'email'    => Str::random(10).'@ubiky.test',
            'password' => 'password123',
            'status'   => 'active',
        ]);

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => $roleName, 'active' => true]);

        UserRole::create([
            'user_role_id' => (string) Str::uuid(),
            'user_id'      => $user->user_id,
            'role_id'      => $role->role_id,
        ]);

        return $user->fresh();
    }

    private function makePlan(string $code, array $limits = []): Plans
    {
        return Plans::create(array_merge([
            'plan_id'       => (string) Str::uuid(),
            'code'          => $code,
            'name'          => ucfirst($code),
            'price'         => 0,
            'duration_days' => 30,
            'status'        => true,
        ], $limits));
    }

    private function makeBusiness(User $owner, ?Plans $plan = null): Business
    {
        $business = Business::create([
            'business_id'   => (string) Str::uuid(),
            'owner_user_id' => $owner->user_id,
            'category_id'   => $this->category->category_id,
            'city_id'       => $this->city->city_id,
            'country_id'    => $this->country->country_id,
            'name'          => 'Negocio '.Str::random(4),
            'status'        => 'approved',
        ]);

        if ($plan) {
            BusinessSubscriptions::create([
                'subscription_id' => (string) Str::uuid(),
                'business_id'     => $business->business_id,
                'plan_id'         => $plan->plan_id,
                'starts_at'       => now()->subDay(),
                'ends_at'         => now()->addMonth(),
                'active'          => true,
            ]);
        }

        return $business->fresh();
    }

    private function makeCoupon(array $attrs = []): Coupon
    {
        return Coupon::create(array_merge([
            'coupon_id'     => (string) Str::uuid(),
            'business_id'   => $this->business->business_id,
            'type'          => Coupon::TYPE_DISCOUNT,
            'title'         => 'Bono de prueba',
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'ends_at'       => now()->addDays(7),
            'status'        => Coupon::STATUS_DRAFT,
        ], $attrs));
    }

    private function asOwner(): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($this->owner)];
    }

    private function makeAppUser(array $attrs = []): AppUser
    {
        return AppUser::create(array_merge([
            'name'     => 'Consumidor',
            'email'    => Str::random(10).'@usuario.test',
            'phone'    => '300'.random_int(1000000, 9999999),
            'password' => 'password123',
            'status'   => 'active',
        ], $attrs));
    }

    private function asAppUser(AppUser $user): array
    {
        return ['Authorization' => 'Bearer '.auth('app')->login($user)];
    }

    // -----------------------------------------------------------------
    // Creacion y publicacion
    // -----------------------------------------------------------------

    public function test_el_negocio_crea_un_bono_como_borrador(): void
    {
        $this->postJson("/api/businesses/{$this->business->business_id}/coupons", [
            'type'           => 'discount',
            'title'          => '20% en almuerzos',
            'discount_type'  => 'percentage',
            'discount_value' => 20,
            'ends_at'        => now()->addWeek()->toDateTimeString(),
        ], $this->asOwner())
            ->assertCreated()
            ->assertJsonPath('coupon.status', Coupon::STATUS_DRAFT);
    }

    public function test_un_borrador_no_aparece_en_el_feed_publico(): void
    {
        $this->makeCoupon();

        $this->getJson('/api/coupons/public')->assertSuccessful()->assertJsonCount(0, 'data');
    }

    public function test_publicar_deja_el_bono_activo_y_visible(): void
    {
        $coupon = $this->makeCoupon();

        $this->postJson("/api/coupons/{$coupon->coupon_id}/publish", [], $this->asOwner())
            ->assertSuccessful()
            ->assertJsonPath('coupon.status', Coupon::STATUS_ACTIVE);

        $this->getJson('/api/coupons/public')->assertJsonCount(1, 'data');
    }

    public function test_un_bono_con_inicio_futuro_queda_programado(): void
    {
        $coupon = $this->makeCoupon([
            'starts_at' => now()->addDays(2),
            'ends_at'   => now()->addDays(9),
        ]);

        $this->postJson("/api/coupons/{$coupon->coupon_id}/publish", [], $this->asOwner())
            ->assertSuccessful()
            ->assertJsonPath('coupon.status', Coupon::STATUS_SCHEDULED);

        // Todavía no debe verse en el feed público.
        $this->getJson('/api/coupons/public')->assertJsonCount(0, 'data');
    }

    public function test_una_promocion_flash_exige_duracion_stock_y_radio(): void
    {
        $coupon = $this->makeCoupon(['type' => Coupon::TYPE_FLASH]);

        $this->postJson("/api/coupons/{$coupon->coupon_id}/publish", [], $this->asOwner())
            ->assertStatus(422);
    }

    public function test_no_se_puede_publicar_un_bono_con_fecha_final_pasada(): void
    {
        $coupon = $this->makeCoupon();
        $coupon->forceFill(['ends_at' => now()->subDay()])->save();

        $this->postJson("/api/coupons/{$coupon->coupon_id}/publish", [], $this->asOwner())
            ->assertStatus(422);
    }

    // -----------------------------------------------------------------
    // Cupo del plan
    // -----------------------------------------------------------------

    public function test_el_cupo_del_plan_bloquea_la_publicacion(): void
    {
        $owner = $this->makeUser('Business');
        $business = $this->makeBusiness($owner, $this->makePlan('free', ['max_active_coupons' => 2]));

        $headers = ['Authorization' => 'Bearer '.JWTAuth::fromUser($owner)];

        for ($i = 0; $i < 2; $i++) {
            $coupon = Coupon::create([
                'coupon_id'      => (string) Str::uuid(),
                'business_id'    => $business->business_id,
                'type'           => Coupon::TYPE_DISCOUNT,
                'title'          => "Bono {$i}",
                'discount_type'  => 'percentage',
                'discount_value' => 10,
                'ends_at'        => now()->addWeek(),
                'status'         => Coupon::STATUS_DRAFT,
            ]);

            $this->postJson("/api/coupons/{$coupon->coupon_id}/publish", [], $headers)->assertSuccessful();
        }

        $tercero = Coupon::create([
            'coupon_id'      => (string) Str::uuid(),
            'business_id'    => $business->business_id,
            'type'           => Coupon::TYPE_DISCOUNT,
            'title'          => 'Uno de más',
            'discount_type'  => 'percentage',
            'discount_value' => 10,
            'ends_at'        => now()->addWeek(),
            'status'         => Coupon::STATUS_DRAFT,
        ]);

        // 402: el bloqueo es por plan, y la interfaz debe invitar a mejorarlo.
        $this->postJson("/api/coupons/{$tercero->coupon_id}/publish", [], $headers)
            ->assertStatus(402);
    }

    public function test_los_borradores_no_consumen_cupo(): void
    {
        $this->makeCoupon();
        $this->makeCoupon();

        $this->getJson("/api/businesses/{$this->business->business_id}/coupons/quota", $this->asOwner())
            ->assertJsonPath('published', 0);
    }

    // -----------------------------------------------------------------
    // Transiciones
    // -----------------------------------------------------------------

    public function test_pausar_retira_el_bono_del_feed(): void
    {
        $coupon = $this->makeCoupon();
        app(CouponService::class)->publish($coupon);

        $this->postJson("/api/coupons/{$coupon->coupon_id}/pause", [], $this->asOwner())
            ->assertSuccessful();

        $this->getJson('/api/coupons/public')->assertJsonCount(0, 'data');
    }

    public function test_cancelar_no_anula_los_cupones_ya_reclamados(): void
    {
        $coupon = $this->makeCoupon();
        app(CouponService::class)->publish($coupon);

        $user = $this->makeAppUser();
        $claim = app(CouponService::class)->claim($coupon->fresh(), $user);

        $this->postJson("/api/coupons/{$coupon->coupon_id}/cancel", [], $this->asOwner())
            ->assertSuccessful();

        // El usuario tomó el bono de buena fe: su cupón sigue vigente.
        $this->assertSame(CouponClaim::STATUS_CLAIMED, $claim->fresh()->status);
        $this->assertTrue($claim->fresh()->isRedeemable());
    }

    public function test_un_bono_publicado_no_se_puede_eliminar(): void
    {
        $coupon = $this->makeCoupon();
        app(CouponService::class)->publish($coupon);

        $this->deleteJson("/api/coupons/{$coupon->coupon_id}", [], $this->asOwner())
            ->assertStatus(422);
    }

    public function test_un_borrador_si_se_puede_eliminar(): void
    {
        $coupon = $this->makeCoupon();

        $this->deleteJson("/api/coupons/{$coupon->coupon_id}", [], $this->asOwner())
            ->assertSuccessful();
    }

    // -----------------------------------------------------------------
    // Autorizacion
    // -----------------------------------------------------------------

    public function test_un_negocio_no_puede_gestionar_los_bonos_de_otro(): void
    {
        $intruso = $this->makeUser('Business');
        $coupon  = $this->makeCoupon();

        $this->putJson("/api/coupons/{$coupon->coupon_id}", [
            'title' => 'Secuestrado',
        ], ['Authorization' => 'Bearer '.JWTAuth::fromUser($intruso)])->assertStatus(403);
    }

    public function test_un_negocio_no_puede_asociar_sedes_de_otro_negocio(): void
    {
        $otroDuenio = $this->makeUser('Business');
        $otroNegocio = $this->makeBusiness($otroDuenio);

        $sedeAjena = \App\Models\BusinessBranches::create([
            'business_branches_id' => (string) Str::uuid(),
            'business_id' => $otroNegocio->business_id,
            'name'        => 'Sede ajena',
            'city_id'     => $this->city->city_id,
            'country_id'  => $this->country->country_id,
        ]);

        $this->postJson("/api/businesses/{$this->business->business_id}/coupons", [
            'type'                    => 'discount',
            'title'                   => 'Con sede ajena',
            'discount_type'           => 'percentage',
            'discount_value'          => 10,
            'ends_at'                 => now()->addWeek()->toDateTimeString(),
            'applies_to_all_branches' => false,
            'branch_ids'              => [$sedeAjena->business_branches_id],
        ], $this->asOwner())->assertCreated();

        // La sede ajena se descarta en silencio: no queda asociada.
        $this->assertDatabaseCount('coupon_branches', 0);
    }

    // -----------------------------------------------------------------
    // Vencimiento programado
    // -----------------------------------------------------------------

    public function test_el_comando_vence_los_bonos_caducados(): void
    {
        $coupon = $this->makeCoupon(['ends_at' => now()->addHours(2)]);
        app(CouponService::class)->publish($coupon);

        $this->travel(3)->hours();
        $this->artisan('ubiky:refresh-coupons')->assertSuccessful();

        $this->assertSame(Coupon::STATUS_EXPIRED, $coupon->fresh()->status);
    }

    public function test_el_comando_activa_los_bonos_programados(): void
    {
        $coupon = $this->makeCoupon([
            'starts_at' => now()->addHour(),
            'ends_at'   => now()->addWeek(),
        ]);
        app(CouponService::class)->publish($coupon);

        $this->assertSame(Coupon::STATUS_SCHEDULED, $coupon->fresh()->status);

        $this->travel(2)->hours();
        $this->artisan('ubiky:refresh-coupons');

        $this->assertSame(Coupon::STATUS_ACTIVE, $coupon->fresh()->status);
    }

    public function test_el_temporizador_de_la_flash_manda_sobre_la_fecha_final(): void
    {
        $coupon = $this->makeCoupon([
            'type'                   => Coupon::TYPE_FLASH,
            'flash_duration_minutes' => 120,
            'total_stock'            => 15,
            'proximity_radius_km'    => 2,
            'ends_at'                => now()->addDays(30),
        ]);

        app(CouponService::class)->publish($coupon);

        $this->travel(3)->hours();
        $this->artisan('ubiky:refresh-coupons');

        // Aunque ends_at sea dentro de un mes, la flash dura dos horas.
        $this->assertSame(Coupon::STATUS_EXPIRED, $coupon->fresh()->status);
    }

    public function test_el_comando_vence_los_cupones_reclamados_y_no_canjeados(): void
    {
        $coupon = $this->makeCoupon(['claim_validity_hours' => 2, 'ends_at' => now()->addMonth()]);
        app(CouponService::class)->publish($coupon);

        $claim = app(CouponService::class)->claim($coupon->fresh(), $this->makeAppUser());

        $this->travel(3)->hours();
        $this->artisan('ubiky:refresh-coupons');

        $this->assertSame(CouponClaim::STATUS_EXPIRED, $claim->fresh()->status);
    }
}
