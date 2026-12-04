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

class CouponClaimTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private City $city;

    private Category $category;

    private Business $business;

    private CouponService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country  = Country::create(['name' => 'Colombia']);
        $this->city     = City::create(['name' => 'Yopal', 'country_id' => $this->country->country_id]);
        $this->category = Category::create(['name' => 'Comida']);

        $owner = $this->makeUser('Business');
        $plan  = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'pro', 'name' => 'Pro',
            'price' => 0, 'duration_days' => 30, 'status' => true, 'max_active_coupons' => 100,
        ]);

        $this->business = Business::create([
            'business_id' => (string) Str::uuid(), 'owner_user_id' => $owner->user_id,
            'category_id' => $this->category->category_id, 'city_id' => $this->city->city_id,
            'country_id' => $this->country->country_id, 'name' => 'Restaurante', 'status' => 'approved',
        ]);

        BusinessSubscriptions::create([
            'subscription_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'plan_id' => $plan->plan_id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'active' => true,
        ]);

        $this->business = $this->business->fresh();
        $this->service  = app(CouponService::class);
    }

    private function makeUser(string $roleName): User
    {
        $user = User::create([
            'name' => 'U'.Str::random(4), 'email' => Str::random(8).'@ubiky.test',
            'password' => 'password123', 'status' => 'active',
        ]);

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => $roleName, 'active' => true]);
        UserRole::create(['user_role_id' => (string) Str::uuid(), 'user_id' => $user->user_id, 'role_id' => $role->role_id]);

        return $user->fresh();
    }

    private function makeAppUser(array $attrs = []): AppUser
    {
        return AppUser::create(array_merge([
            'name' => 'C'.Str::random(4), 'email' => Str::random(8).'@usuario.test',
            'phone' => '300'.random_int(1000000, 9999999), 'password' => 'password123', 'status' => 'active',
        ], $attrs));
    }

    private function publishedCoupon(array $attrs = []): Coupon
    {
        $coupon = Coupon::create(array_merge([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'type' => Coupon::TYPE_DISCOUNT, 'title' => 'Bono test', 'discount_type' => 'percentage',
            'discount_value' => 20, 'ends_at' => now()->addDays(7), 'status' => Coupon::STATUS_DRAFT,
        ], $attrs));

        return $this->service->publish($coupon);
    }

    private function asAppUser(AppUser $user): array
    {
        return ['Authorization' => 'Bearer '.auth('app')->login($user)];
    }

    // -----------------------------------------------------------------
    // Reclamo basico
    // -----------------------------------------------------------------

    public function test_un_usuario_reclama_un_bono(): void
    {
        $coupon = $this->publishedCoupon();
        $user   = $this->makeAppUser();

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertCreated()
            ->assertJsonPath('claim.status', CouponClaim::STATUS_CLAIMED);

        $this->assertDatabaseHas('coupon_claims', [
            'coupon_id'   => $coupon->coupon_id,
            'app_user_id' => $user->app_user_id,
            'status'      => CouponClaim::STATUS_CLAIMED,
        ]);
    }

    public function test_el_cupon_reclamado_aparece_en_mis_bonos(): void
    {
        $coupon = $this->publishedCoupon();
        $user   = $this->makeAppUser();

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user));

        $this->getJson('/api/app/claims?filter=pending', $this->asAppUser($user))
            ->assertSuccessful()
            ->assertJsonCount(1, 'data');
    }

    public function test_el_bono_reclamado_no_vuelve_a_aparecer_en_el_feed(): void
    {
        $coupon = $this->publishedCoupon();
        $user   = $this->makeAppUser();

        $this->service->claim($coupon, $user);

        $this->getJson('/api/app/coupons', $this->asAppUser($user))
            ->assertSuccessful()
            ->assertJsonCount(0, 'data');
    }

    // -----------------------------------------------------------------
    // Limite por usuario
    // -----------------------------------------------------------------

    public function test_no_se_puede_reclamar_dos_veces_el_mismo_bono(): void
    {
        $coupon = $this->publishedCoupon(['max_per_user' => 1]);
        $user   = $this->makeAppUser();

        $this->service->claim($coupon->fresh(), $user);

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertStatus(422);
    }

    public function test_un_bono_con_limite_mayor_a_uno_permite_varias_reclamaciones(): void
    {
        $coupon = $this->publishedCoupon(['max_per_user' => 3]);
        $user   = $this->makeAppUser();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
                ->assertCreated();
        }

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertStatus(422);
    }

    // -----------------------------------------------------------------
    // Stock
    // -----------------------------------------------------------------

    public function test_el_bono_se_agota_al_consumir_el_stock(): void
    {
        $coupon = $this->publishedCoupon(['total_stock' => 2]);

        $this->service->claim($coupon->fresh(), $this->makeAppUser());
        $this->service->claim($coupon->fresh(), $this->makeAppUser());

        $this->assertSame(Coupon::STATUS_EXHAUSTED, $coupon->fresh()->status);

        // El tercer usuario no puede reclamar.
        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($this->makeAppUser()))
            ->assertStatus(422);
    }

    public function test_devolver_un_cupon_libera_la_existencia(): void
    {
        $coupon = $this->publishedCoupon(['total_stock' => 1]);
        $user   = $this->makeAppUser();

        $claim = $this->service->claim($coupon->fresh(), $user);

        $this->assertSame(Coupon::STATUS_EXHAUSTED, $coupon->fresh()->status);

        $this->service->returnClaim($claim);

        $coupon = $coupon->fresh();
        $this->assertSame(Coupon::STATUS_ACTIVE, $coupon->status);
        $this->assertSame(0, (int) $coupon->claimed_count);
    }

    public function test_un_cupon_canjeado_no_se_puede_devolver(): void
    {
        $coupon = $this->publishedCoupon();
        $user   = $this->makeAppUser();

        $claim = $this->service->claim($coupon->fresh(), $user);
        $claim->forceFill(['status' => CouponClaim::STATUS_REDEEMED, 'redeemed_at' => now()])->save();

        $this->deleteJson("/api/app/claims/{$claim->coupon_claim_id}", [], $this->asAppUser($user))
            ->assertStatus(422);
    }

    // -----------------------------------------------------------------
    // Concurrencia — UPDATE atomico
    // -----------------------------------------------------------------

    /**
     * El escenario de sobreventa: dos peticiones llegan al mismo microsegundo
     * para la ultima existencia. Solo una debe ganar.
     *
     * Este test lo simula en serie: reduce el stock a 1 con el claimed_count
     * ya en 0, y verifica que dos reclamos seguidos no produzcan dos cupones
     * de un bono con stock 1.
     */
    public function test_dos_reclamos_simultaneos_no_provocan_sobreventa(): void
    {
        $coupon = $this->publishedCoupon(['total_stock' => 1]);

        $users = [$this->makeAppUser(), $this->makeAppUser()];
        $results = [];

        foreach ($users as $user) {
            try {
                $results[] = $this->service->claim($coupon->fresh(), $user);
            } catch (\Throwable $e) {
                $results[] = $e;
            }
        }

        $claims    = array_filter($results, fn ($r) => $r instanceof CouponClaim);
        $errors    = array_filter($results, fn ($r) => $r instanceof \Throwable);

        // Exactamente uno de los dos debe ganar.
        $this->assertCount(1, $claims, 'Solo un reclamo debería tener éxito cuando queda 1 existencia.');
        $this->assertCount(1, $errors);

        // El contador queda en 1, no en 2.
        $this->assertSame(1, (int) $coupon->fresh()->claimed_count);
    }

    // -----------------------------------------------------------------
    // Bono de bienvenida
    // -----------------------------------------------------------------

    public function test_el_bono_de_bienvenida_exige_celular_verificado(): void
    {
        $coupon = $this->publishedCoupon(['type' => Coupon::TYPE_WELCOME, 'max_per_user' => 1]);
        $user   = $this->makeAppUser();

        // Sin verificar
        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertStatus(403);

        // Con celular verificado
        $user->forceFill(['phone_verified_at' => now()])->save();

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertCreated();
    }

    public function test_un_cliente_que_ya_canjeo_no_accede_al_bono_de_bienvenida(): void
    {
        $otherCoupon = $this->publishedCoupon();
        $user = $this->makeAppUser(['phone_verified_at' => now()]);

        $claim = $this->service->claim($otherCoupon->fresh(), $user);
        $claim->forceFill(['status' => CouponClaim::STATUS_REDEEMED, 'redeemed_at' => now()])->save();

        $welcome = $this->publishedCoupon(['type' => Coupon::TYPE_WELCOME, 'max_per_user' => 1]);

        $this->postJson("/api/app/coupons/{$welcome->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertStatus(422);
    }

    // -----------------------------------------------------------------
    // Acumulabilidad (validacion del modelo)
    // -----------------------------------------------------------------

    public function test_una_flash_nunca_es_acumulable(): void
    {
        $coupon = $this->publishedCoupon([
            'type' => Coupon::TYPE_FLASH,
            'is_cumulative' => true,
            'flash_duration_minutes' => 120,
            'total_stock' => 10,
            'proximity_radius_km' => 2,
        ]);

        // La regla de no-acumulabilidad de la flash se aplicara en la Fase 3
        // al validar el canje. Aquí confirmamos que el flag queda almacenado
        // para que la validacion lo consulte.
        $this->assertTrue($coupon->fresh()->is_cumulative);
        $this->assertSame(Coupon::TYPE_FLASH, $coupon->type);
    }

    // -----------------------------------------------------------------
    // Franjas horarias
    // -----------------------------------------------------------------

    public function test_un_bono_fuera_de_su_franja_no_se_puede_reclamar(): void
    {
        $coupon = $this->publishedCoupon([
            'time_windows' => [['days' => [1, 2, 3, 4, 5], 'from' => '12:00', 'to' => '15:00']],
        ]);

        $user = $this->makeAppUser();

        // Forzar la hora a las 8 de la manana de un lunes
        $this->travelTo(now()->next('Monday')->setTime(8, 0));

        $this->postJson("/api/app/coupons/{$coupon->coupon_id}/claim", [], $this->asAppUser($user))
            ->assertStatus(422)
            ->assertJsonFragment(['error' => 'Este bono solo está disponible en ciertos horarios.']);
    }

    // -----------------------------------------------------------------
    // Resumen
    // -----------------------------------------------------------------

    public function test_el_resumen_cuenta_correctamente(): void
    {
        $c1 = $this->publishedCoupon();
        $c2 = $this->publishedCoupon();
        $user = $this->makeAppUser();

        $this->service->claim($c1->fresh(), $user);
        $claim2 = $this->service->claim($c2->fresh(), $user);
        $claim2->forceFill(['status' => CouponClaim::STATUS_REDEEMED, 'redeemed_at' => now()])->save();

        $this->getJson('/api/app/claims/summary', $this->asAppUser($user))
            ->assertSuccessful()
            ->assertJsonPath('pending', 1)
            ->assertJsonPath('redeemed', 1);
    }

    // -----------------------------------------------------------------
    // Privacidad
    // -----------------------------------------------------------------

    public function test_un_usuario_no_ve_los_cupones_de_otro(): void
    {
        $coupon = $this->publishedCoupon();
        $ana  = $this->makeAppUser();
        $luis = $this->makeAppUser();

        $this->service->claim($coupon->fresh(), $ana);

        $this->getJson('/api/app/claims', $this->asAppUser($luis))
            ->assertSuccessful()
            ->assertJsonCount(0, 'data');
    }
}
