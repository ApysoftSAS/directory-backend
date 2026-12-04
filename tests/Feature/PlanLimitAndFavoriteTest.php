<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\Business;
use App\Models\BusinessBranches;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\Favorite;
use App\Models\Plans;
use App\Services\PlanLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanLimitAndFavoriteTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;

    private City $city;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country  = Country::create(['name' => 'Colombia']);
        $this->city     = City::create(['name' => 'Yopal', 'country_id' => $this->country->country_id]);
        $this->category = Category::create(['name' => 'Comida']);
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

    private function makeBusiness(?Plans $plan = null, string $status = 'approved'): Business
    {
        $business = Business::create([
            'business_id' => (string) Str::uuid(),
            'category_id' => $this->category->category_id,
            'city_id'     => $this->city->city_id,
            'country_id'  => $this->country->country_id,
            'name'        => 'Negocio '.Str::random(5),
            'status'      => $status,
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

    private function makeBranch(Business $business): BusinessBranches
    {
        return BusinessBranches::create([
            'business_branches_id' => (string) Str::uuid(),
            'business_id' => $business->business_id,
            'name'        => 'Sede '.Str::random(4),
            'city_id'     => $this->city->city_id,
            'country_id'  => $this->country->country_id,
        ]);
    }

    private function makeAppUser(): AppUser
    {
        return AppUser::create([
            'name'     => 'Consumidor',
            'email'    => Str::random(10).'@usuario.test',
            'phone'    => '3001234567',
            'password' => 'password123',
            'status'   => 'active',
        ]);
    }

    // -----------------------------------------------------------------
    // Limites de plan
    // -----------------------------------------------------------------

    public function test_un_negocio_sin_suscripcion_recibe_los_limites_mas_restrictivos(): void
    {
        $business = $this->makeBusiness(null);
        $service  = app(PlanLimitService::class);

        $this->assertSame(1, $service->maxBranches($business));
        $this->assertFalse($service->allowsChannel($business, 'email'));
        $this->assertSame(['app_push'], $service->availableChannels($business));
    }

    public function test_el_plan_free_permite_una_sola_sucursal(): void
    {
        $plan = $this->makePlan('free', ['max_branches' => 1, 'max_active_coupons' => 5]);
        $business = $this->makeBusiness($plan);
        $service = app(PlanLimitService::class);

        $this->assertTrue($service->canCreateBranch($business));

        $this->makeBranch($business);

        $this->assertFalse($service->canCreateBranch($business->fresh()));
        $this->assertSame(0, $service->remainingBranches($business->fresh()));
    }

    public function test_el_plan_pro_permite_tres_sucursales(): void
    {
        $plan = $this->makePlan('pro', [
            'max_branches'         => 3,
            'allows_email_channel' => true,
            'allows_web_push'      => true,
        ]);
        $business = $this->makeBusiness($plan);
        $service = app(PlanLimitService::class);

        $this->makeBranch($business);
        $this->makeBranch($business);

        $this->assertTrue($service->canCreateBranch($business->fresh()));

        $this->makeBranch($business);

        $this->assertFalse($service->canCreateBranch($business->fresh()));
    }

    public function test_los_canales_dependen_del_plan(): void
    {
        $service = app(PlanLimitService::class);

        $free = $this->makeBusiness($this->makePlan('free', [
            'allows_email_channel' => false,
            'allows_web_push'      => false,
        ]));

        $proMax = $this->makeBusiness($this->makePlan('pro_max', [
            'allows_email_channel' => true,
            'allows_web_push'      => true,
        ]));

        // El push en la aplicación es el canal base: está en todos los planes.
        $this->assertTrue($service->allowsChannel($free, 'app_push'));
        $this->assertFalse($service->allowsChannel($free, 'email'));
        $this->assertFalse($service->allowsChannel($free, 'web_push'));

        $this->assertTrue($service->allowsChannel($proMax, 'email'));
        $this->assertTrue($service->allowsChannel($proMax, 'web_push'));
    }

    public function test_una_suscripcion_vencida_no_otorga_los_limites_del_plan(): void
    {
        $plan = $this->makePlan('pro_max', ['max_branches' => 6, 'allows_email_channel' => true]);
        $business = $this->makeBusiness($plan);

        BusinessSubscriptions::where('business_id', $business->business_id)
            ->update(['ends_at' => now()->subDay()]);

        $service = app(PlanLimitService::class);
        $business = $business->fresh();

        $this->assertSame(1, $service->maxBranches($business));
        $this->assertFalse($service->allowsChannel($business, 'email'));
    }

    public function test_un_plan_sin_codigo_cae_a_los_limites_restrictivos(): void
    {
        // Si alguien crea un plan desde el panel y olvida el código, el
        // sistema no debe regalar límites altos por accidente.
        $plan = Plans::create([
            'plan_id'       => (string) Str::uuid(),
            'code'          => null,
            'name'          => 'Plan improvisado',
            'price'         => 99000,
            'duration_days' => 30,
            'max_branches'  => 99,
            'status'        => true,
        ]);

        $business = $this->makeBusiness($plan);

        $this->assertSame(1, app(PlanLimitService::class)->maxBranches($business));
    }

    public function test_el_resumen_expone_uso_y_disponibilidad(): void
    {
        $plan = $this->makePlan('pro', ['max_branches' => 3, 'max_active_coupons' => 100]);
        $business = $this->makeBusiness($plan);
        $this->makeBranch($business);

        $summary = app(PlanLimitService::class)->summary($business->fresh());

        $this->assertSame('pro', $summary['plan']['code']);
        $this->assertSame(1, $summary['branches']['used']);
        $this->assertSame(3, $summary['branches']['max']);
        $this->assertSame(2, $summary['branches']['remaining']);
    }

    // -----------------------------------------------------------------
    // Favoritos
    // -----------------------------------------------------------------

    public function test_un_usuario_puede_marcar_y_quitar_favoritos(): void
    {
        $user = $this->makeAppUser();
        $business = $this->makeBusiness();
        $headers = ['Authorization' => 'Bearer '.auth('app')->login($user)];

        $this->postJson('/api/app/favorites', ['business_id' => $business->business_id], $headers)
            ->assertCreated();

        $this->getJson('/api/app/favorites/'.$business->business_id.'/check', $headers)
            ->assertJson(['is_favorite' => true]);

        $this->deleteJson('/api/app/favorites/'.$business->business_id, [], $headers)
            ->assertSuccessful();

        $this->getJson('/api/app/favorites/'.$business->business_id.'/check', $headers)
            ->assertJson(['is_favorite' => false]);
    }

    public function test_marcar_dos_veces_no_duplica_el_favorito(): void
    {
        $user = $this->makeAppUser();
        $business = $this->makeBusiness();
        $headers = ['Authorization' => 'Bearer '.auth('app')->login($user)];

        $this->postJson('/api/app/favorites', ['business_id' => $business->business_id], $headers);
        $this->postJson('/api/app/favorites', ['business_id' => $business->business_id], $headers)
            ->assertSuccessful();

        $this->assertSame(1, Favorite::where('app_user_id', $user->app_user_id)->count());
    }

    public function test_no_se_puede_marcar_un_negocio_no_aprobado(): void
    {
        $user = $this->makeAppUser();
        $business = $this->makeBusiness(null, 'pending');
        $headers = ['Authorization' => 'Bearer '.auth('app')->login($user)];

        $this->postJson('/api/app/favorites', ['business_id' => $business->business_id], $headers)
            ->assertStatus(422);
    }

    public function test_los_favoritos_son_privados_de_cada_usuario(): void
    {
        $ana = $this->makeAppUser();
        $luis = $this->makeAppUser();
        $business = $this->makeBusiness();

        $this->postJson('/api/app/favorites', ['business_id' => $business->business_id], [
            'Authorization' => 'Bearer '.auth('app')->login($ana),
        ])->assertCreated();

        $this->getJson('/api/app/favorites', [
            'Authorization' => 'Bearer '.auth('app')->login($luis),
        ])->assertSuccessful()->assertJsonCount(0, 'data');
    }
}
