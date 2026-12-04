<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AppUserPreference;
use App\Models\Business;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Country;
use App\Models\Favorite;
use App\Models\NotificationCampaign;
use App\Models\NotificationDelivery;
use App\Models\NotificationQuota;
use App\Models\NotificationTemplate;
use App\Models\Plans;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\CouponService;
use App\Services\Notification\NotificationEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class NotificationEngineTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;
    private City $city;
    private Category $category;
    private User $owner;
    private Business $business;
    private Plans $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->country  = Country::create(['name' => 'Colombia']);
        $this->city     = City::create(['name' => 'Yopal', 'country_id' => $this->country->country_id]);
        $this->category = Category::create(['name' => 'Comida']);
        $this->owner    = $this->makeUser('Business');
        $this->plan     = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'pro', 'name' => 'Pro',
            'price' => 30000, 'duration_days' => 30, 'status' => true,
            'max_active_coupons' => 100, 'max_notified_users' => 10,
            'allows_email_channel' => true, 'allows_web_push' => true,
        ]);
        $this->business = Business::create([
            'business_id' => (string) Str::uuid(), 'owner_user_id' => $this->owner->user_id,
            'category_id' => $this->category->category_id, 'city_id' => $this->city->city_id,
            'country_id' => $this->country->country_id, 'name' => 'Restaurante', 'status' => 'approved',
        ]);
        BusinessSubscriptions::create([
            'subscription_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'plan_id' => $this->plan->plan_id, 'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(), 'active' => true,
        ]);
        $this->business = $this->business->fresh();
    }

    private function makeUser(string $role): User
    {
        $user = User::create(['name' => 'U'.Str::random(4), 'email' => Str::random(8).'@t.co', 'password' => 'p', 'status' => 'active']);
        $r = Role::firstOrCreate(['name' => $role], ['description' => $role, 'active' => true]);
        UserRole::create(['user_role_id' => (string) Str::uuid(), 'user_id' => $user->user_id, 'role_id' => $r->role_id]);
        return $user->fresh();
    }

    private function makeAppUser(array $a = []): AppUser
    {
        $user = AppUser::create(array_merge([
            'name' => 'C'.Str::random(4), 'email' => Str::random(8).'@u.test',
            'phone' => '300'.random_int(1000000, 9999999), 'status' => 'active',
            'city_id' => $this->city->city_id,
        ], $a));
        AppUserPreference::create([
            'app_user_preference_id' => (string) Str::uuid(),
            'app_user_id' => $user->app_user_id,
            'accepts_app_push' => true, 'accepts_email' => true, 'opted_out' => false,
        ]);
        return $user;
    }

    private function makeTemplate(): NotificationTemplate
    {
        return NotificationTemplate::create([
            'notification_template_id' => (string) Str::uuid(),
            'name' => 'Nuevo bono', 'slug' => 'nuevo-bono-'.Str::random(4),
            'purpose' => 'coupon_new', 'subject' => '{{business_name}} tiene algo para ti',
            'body_push' => '{{coupon_title}} en {{business_name}}',
            'body_email' => '<p>{{user_name}}, {{coupon_title}} te espera en {{business_name}}</p>',
        ]);
    }

    private function asOwner(): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($this->owner)];
    }

    // -----------------------------------------------------------------

    public function test_una_campana_segmenta_por_ciudad(): void
    {
        $inCity  = $this->makeAppUser(['city_id' => $this->city->city_id]);
        $outCity = $this->makeAppUser(['city_id' => null]);

        $engine = app(NotificationEngine::class);
        $campaign = $engine->createCampaign($this->business, 'Promo', template: $this->makeTemplate());

        $this->assertSame(1, $campaign->total_recipients);
    }

    public function test_una_campana_segmenta_por_favoritos(): void
    {
        $fan    = $this->makeAppUser();
        $noFan  = $this->makeAppUser();

        Favorite::create([
            'favorite_id' => (string) Str::uuid(),
            'app_user_id' => $fan->app_user_id,
            'business_id' => $this->business->business_id,
        ]);

        $engine = app(NotificationEngine::class);
        $campaign = $engine->createCampaign(
            $this->business, 'Solo fans',
            segmentation: ['favorites_only' => true],
            template: $this->makeTemplate(),
        );

        $this->assertSame(1, $campaign->total_recipients);
    }

    public function test_los_usuarios_que_optaron_por_no_recibir_se_saltan(): void
    {
        $quiet = $this->makeAppUser();
        $quiet->preferences->forceFill(['opted_out' => true])->save();

        $normal = $this->makeAppUser();

        $engine = app(NotificationEngine::class);
        $campaign = $engine->createCampaign($this->business, 'Test', template: $this->makeTemplate());

        $this->assertSame(1, $campaign->total_recipients);

        $skipped = NotificationDelivery::where('notification_campaign_id', $campaign->notification_campaign_id)
            ->where('status', 'skipped')->count();
        $this->assertSame(1, $skipped);
    }

    public function test_el_cupo_del_plan_limita_los_destinatarios(): void
    {
        // Plan permite 10. Creo 15 usuarios.
        for ($i = 0; $i < 15; $i++) {
            $this->makeAppUser();
        }

        $engine = app(NotificationEngine::class);
        $campaign = $engine->createCampaign($this->business, 'Masiva', template: $this->makeTemplate());

        $this->assertLessThanOrEqual(10, $campaign->total_recipients);
    }

    public function test_una_segunda_campana_consume_el_cupo_restante(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->makeAppUser();
        }

        $engine = app(NotificationEngine::class);
        $engine->createCampaign($this->business, 'Primera', template: $this->makeTemplate());

        $campaign2 = $engine->createCampaign($this->business, 'Segunda', template: $this->makeTemplate());

        // La primera consumio 10, la segunda no tiene cupo
        $this->assertSame(NotificationCampaign::STATUS_CANCELLED, $campaign2->status);
    }

    public function test_las_transaccionales_no_consumen_cupo(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->makeAppUser();
        }

        // Agotar el cupo con una promocional
        $engine = app(NotificationEngine::class);
        $engine->createCampaign($this->business, 'Promo', template: $this->makeTemplate());

        // La transaccional debe pasar igual
        $campaign = $engine->createCampaign(
            $this->business, 'Confirmacion',
            type: 'transactional',
            template: $this->makeTemplate(),
        );

        $this->assertGreaterThan(0, $campaign->total_recipients);
    }

    public function test_los_canales_no_disponibles_en_el_plan_se_descartan(): void
    {
        // Plan free sin correo ni web push
        $freePlan = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'free', 'name' => 'Free',
            'price' => 0, 'duration_days' => 30, 'status' => true,
            'max_notified_users' => 200, 'allows_email_channel' => false, 'allows_web_push' => false,
        ]);
        $freeBiz = Business::create([
            'business_id' => (string) Str::uuid(), 'owner_user_id' => $this->owner->user_id,
            'category_id' => $this->category->category_id, 'city_id' => $this->city->city_id,
            'country_id' => $this->country->country_id, 'name' => 'Free Biz', 'status' => 'approved',
        ]);
        BusinessSubscriptions::create([
            'subscription_id' => (string) Str::uuid(), 'business_id' => $freeBiz->business_id,
            'plan_id' => $freePlan->plan_id, 'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(), 'active' => true,
        ]);

        $this->makeAppUser();

        $engine = app(NotificationEngine::class);
        $campaign = $engine->createCampaign(
            $freeBiz->fresh(), 'Test',
            requestedChannels: ['app_push', 'email', 'web_push'],
            template: $this->makeTemplate(),
        );

        // Solo app_push debe haber pasado
        $channels = NotificationDelivery::where('notification_campaign_id', $campaign->notification_campaign_id)
            ->where('status', 'pending')
            ->pluck('channel')->unique()->values()->toArray();

        $this->assertSame(['app_push'], $channels);
    }

    public function test_el_tope_diario_por_usuario_se_respeta(): void
    {
        $user = $this->makeAppUser();
        $engine = app(NotificationEngine::class);

        // El tope por defecto es 3. Creo 4 campanas.
        for ($i = 0; $i < 4; $i++) {
            $engine->createCampaign($this->business, "Camp $i", template: $this->makeTemplate());
        }

        $pending = NotificationDelivery::where('app_user_id', $user->app_user_id)
            ->where('status', 'pending')->count();
        $skipped = NotificationDelivery::where('app_user_id', $user->app_user_id)
            ->where('skip_reason', 'daily_limit')->count();

        $this->assertSame(3, $pending);
        $this->assertSame(1, $skipped);
    }

    public function test_el_endpoint_crea_y_encola_una_campana(): void
    {
        $this->makeAppUser();
        $template = $this->makeTemplate();

        $this->postJson("/api/businesses/{$this->business->business_id}/campaigns", [
            'title'    => 'Nuevo almuerzo',
            'channels' => ['app_push'],
            'notification_template_id' => $template->notification_template_id,
        ], $this->asOwner())
            ->assertCreated()
            ->assertJsonPath('campaign.status', 'queued');
    }

    public function test_una_campana_se_puede_cancelar_antes_del_envio(): void
    {
        $this->makeAppUser();
        $template = $this->makeTemplate();

        $res = $this->postJson("/api/businesses/{$this->business->business_id}/campaigns", [
            'title' => 'Cancelable', 'channels' => ['app_push'],
            'notification_template_id' => $template->notification_template_id,
        ], $this->asOwner());

        $id = $res->json('campaign.notification_campaign_id');

        $this->postJson("/api/campaigns/{$id}/cancel", [], $this->asOwner())
            ->assertSuccessful();

        $this->assertSame('cancelled', NotificationCampaign::find($id)->status);
    }

    public function test_el_cupo_se_muestra_correctamente(): void
    {
        $this->getJson("/api/businesses/{$this->business->business_id}/campaigns/quota", $this->asOwner())
            ->assertSuccessful()
            ->assertJsonStructure(['max_per_month', 'used', 'remaining', 'channels']);
    }
}
