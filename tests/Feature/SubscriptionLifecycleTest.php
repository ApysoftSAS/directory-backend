<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\Country;
use App\Models\Plans;
use App\Models\AppUser;
use App\Services\CouponService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SubscriptionLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private SubscriptionService $service;
    private Business $business;
    private BusinessSubscriptions $sub;
    private Plans $proPlan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SubscriptionService::class);
        $country  = Country::create(['name' => 'CO']);
        $city     = City::create(['name' => 'Yopal', 'country_id' => $country->country_id]);
        $category = Category::create(['name' => 'Comida']);

        $this->proPlan = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'pro', 'name' => 'Pro',
            'price' => 30000, 'duration_days' => 30, 'status' => true,
            'max_active_coupons' => 100, 'max_branches' => 3,
        ]);

        $this->business = Business::create([
            'business_id' => (string) Str::uuid(), 'category_id' => $category->category_id,
            'city_id' => $city->city_id, 'country_id' => $country->country_id,
            'name' => 'Restaurante', 'status' => 'approved',
        ]);

        $this->sub = BusinessSubscriptions::create([
            'subscription_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'plan_id' => $this->proPlan->plan_id, 'starts_at' => now()->subDays(15),
            'ends_at' => now()->addDays(15), 'active' => true, 'status' => 'active',
        ]);
    }

    public function test_pago_fallido_inicia_reintentos(): void
    {
        $this->service->paymentFailed($this->sub);
        $this->assertSame('payment_failed', $this->sub->fresh()->status);
        $this->assertTrue((bool) $this->sub->fresh()->active); // sigue activa durante reintentos
    }

    public function test_tras_reintentos_agotados_entra_en_gracia(): void
    {
        $this->sub->forceFill(['status' => 'payment_failed', 'retry_count' => 3])->save();
        $this->service->processRetries();
        $this->assertSame('grace', $this->sub->fresh()->status);
        $this->assertNotNull($this->sub->fresh()->grace_ends_at);
    }

    public function test_gracia_vencida_suspende(): void
    {
        $this->sub->forceFill(['status' => 'grace', 'grace_ends_at' => now()->subDay()])->save();
        $this->service->processGraceExpiry();
        $this->assertSame('suspended', $this->sub->fresh()->status);
        $this->assertFalse((bool) $this->sub->fresh()->active);
    }

    public function test_suspension_oculta_bonos_activos(): void
    {
        $coupon = Coupon::create([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'type' => 'discount', 'title' => 'Bono', 'discount_type' => 'percentage',
            'discount_value' => 10, 'ends_at' => now()->addWeek(),
            'status' => 'active', 'published_at' => now(),
        ]);

        $this->service->suspend($this->sub);
        $this->assertSame('paused', $coupon->fresh()->status);
    }

    public function test_suspension_no_anula_cupones_ya_reclamados(): void
    {
        $coupon = Coupon::create([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'type' => 'discount', 'title' => 'Bono', 'discount_type' => 'percentage',
            'discount_value' => 10, 'ends_at' => now()->addWeek(),
            'status' => 'active', 'published_at' => now(),
        ]);

        $user = AppUser::create(['name' => 'U', 'email' => 'u@t.co', 'phone' => '300', 'status' => 'active']);
        $claim = app(CouponService::class)->claim($coupon->fresh(), $user);

        $this->service->suspend($this->sub);

        // El cupon del usuario sigue siendo canjeable.
        $this->assertSame('claimed', $claim->fresh()->status);
        $this->assertTrue($claim->fresh()->isRedeemable());
    }

    public function test_reactivacion_restaura_bonos_vigentes(): void
    {
        $coupon = Coupon::create([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'type' => 'discount', 'title' => 'Bono', 'discount_type' => 'percentage',
            'discount_value' => 10, 'ends_at' => now()->addWeek(),
            'status' => 'active', 'published_at' => now(),
        ]);

        $this->service->suspend($this->sub);
        $this->assertSame('paused', $coupon->fresh()->status);

        $this->service->activate($this->sub);
        $this->assertSame('active', $coupon->fresh()->status);
        $this->assertTrue((bool) $this->sub->fresh()->active);
    }

    public function test_upgrade_es_inmediato(): void
    {
        $proMax = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'pro_max', 'name' => 'Pro Max',
            'price' => 50000, 'duration_days' => 30, 'status' => true, 'max_branches' => 6,
        ]);

        $this->service->upgrade($this->sub, $proMax);
        $this->assertSame($proMax->plan_id, $this->sub->fresh()->plan_id);
        $this->assertSame($this->proPlan->plan_id, $this->sub->fresh()->previous_plan_id);
    }

    public function test_downgrade_se_programa_al_fin_del_ciclo(): void
    {
        $free = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'free', 'name' => 'Free',
            'price' => 0, 'duration_days' => 30, 'status' => true, 'max_branches' => 1,
        ]);

        $this->service->scheduleDowngrade($this->sub, $free);
        $this->assertNotNull($this->sub->fresh()->plan_change_effective_at);
        $this->assertSame($this->proPlan->plan_id, $this->sub->fresh()->previous_plan_id);
    }

    public function test_el_comando_procesa_todo(): void
    {
        $this->sub->forceFill(['status' => 'grace', 'grace_ends_at' => now()->subDay()])->save();
        $this->artisan('ubiky:process-subscriptions')->assertSuccessful();
        $this->assertSame('suspended', $this->sub->fresh()->status);
    }
}
