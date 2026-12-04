<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\BranchValidator;
use App\Models\Business;
use App\Models\BusinessBranches;
use App\Models\BusinessSubscriptions;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\Country;
use App\Models\Plans;
use App\Models\RedemptionLog;
use App\Models\User;
use App\Models\Role;
use App\Models\UserRole;
use App\Services\CouponService;
use App\Services\QrTokenService;
use App\Services\RedemptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class RedemptionTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;
    private City $city;
    private Category $category;
    private User $owner;
    private Business $business;
    private BusinessBranches $branch;
    private BranchValidator $validator;
    private CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->country  = Country::create(['name' => 'Colombia']);
        $this->city     = City::create(['name' => 'Yopal', 'country_id' => $this->country->country_id]);
        $this->category = Category::create(['name' => 'Comida']);

        $this->owner = $this->makeUser('Business');
        $plan = Plans::create([
            'plan_id' => (string) Str::uuid(), 'code' => 'pro', 'name' => 'Pro',
            'price' => 30000, 'duration_days' => 30, 'status' => true,
            'max_active_coupons' => 100, 'max_branches' => 3, 'max_validators_per_branch' => 3,
        ]);

        $this->business = Business::create([
            'business_id' => (string) Str::uuid(), 'owner_user_id' => $this->owner->user_id,
            'category_id' => $this->category->category_id, 'city_id' => $this->city->city_id,
            'country_id' => $this->country->country_id, 'name' => 'Restaurante Test', 'status' => 'approved',
        ]);

        BusinessSubscriptions::create([
            'subscription_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'plan_id' => $plan->plan_id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'active' => true,
        ]);

        $this->branch = BusinessBranches::create([
            'business_branches_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'name' => 'Sede Centro', 'city_id' => $this->city->city_id, 'country_id' => $this->country->country_id,
        ]);

        $this->validator = BranchValidator::create([
            'branch_validator_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'business_branches_id' => $this->branch->business_branches_id,
            'name' => 'Cajero Ana', 'email' => 'ana@cajera.test', 'password' => 'pass123', 'active' => true,
        ]);

        $this->business = $this->business->fresh();
        $this->couponService = app(CouponService::class);
    }

    private function makeUser(string $role): User
    {
        $user = User::create(['name' => 'U'.Str::random(4), 'email' => Str::random(8).'@t.co', 'password' => 'p', 'status' => 'active']);
        $r = Role::firstOrCreate(['name' => $role], ['description' => $role, 'active' => true]);
        UserRole::create(['user_role_id' => (string) Str::uuid(), 'user_id' => $user->user_id, 'role_id' => $r->role_id]);
        return $user->fresh();
    }

    private function makeAppUser(): AppUser
    {
        return AppUser::create([
            'name' => 'C'.Str::random(4), 'email' => Str::random(8).'@u.test',
            'phone' => '300'.random_int(1000000, 9999999), 'password' => 'p123', 'status' => 'active',
        ]);
    }

    private function publishedCoupon(array $a = []): Coupon
    {
        $c = Coupon::create(array_merge([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
            'type' => Coupon::TYPE_DISCOUNT, 'title' => 'Bono', 'discount_type' => 'percentage',
            'discount_value' => 20, 'ends_at' => now()->addDays(7), 'status' => Coupon::STATUS_DRAFT,
        ], $a));
        return $this->couponService->publish($c);
    }

    private function claimedCoupon(?AppUser $user = null, array $a = []): CouponClaim
    {
        $user ??= $this->makeAppUser();
        $coupon = $this->publishedCoupon($a);
        return $this->couponService->claim($coupon->fresh(), $user);
    }

    private function asValidator(): array
    {
        return ['Authorization' => 'Bearer '.auth('validator')->login($this->validator)];
    }

    private function asOwner(): array
    {
        return ['Authorization' => 'Bearer '.JWTAuth::fromUser($this->owner)];
    }

    // -----------------------------------------------------------------
    // Login del validador
    // -----------------------------------------------------------------

    public function test_el_validador_inicia_sesion(): void
    {
        $this->postJson('/api/validator/login', [
            'email' => 'ana@cajera.test', 'password' => 'pass123',
        ])->assertSuccessful()->assertJsonStructure(['token', 'validator']);
    }

    public function test_un_validador_desactivado_no_puede_entrar(): void
    {
        $this->validator->forceFill(['active' => false])->save();

        $this->postJson('/api/validator/login', [
            'email' => 'ana@cajera.test', 'password' => 'pass123',
        ])->assertStatus(403);
    }

    public function test_un_token_de_validador_no_sirve_en_el_panel(): void
    {
        $this->getJson('/api/users', $this->asValidator())->assertStatus(403);
    }

    public function test_un_token_administrativo_no_sirve_como_validador(): void
    {
        $this->getJson('/api/validator/me', $this->asOwner())->assertStatus(403);
    }

    // -----------------------------------------------------------------
    // Canje por código de texto
    // -----------------------------------------------------------------

    public function test_canje_exitoso_por_codigo(): void
    {
        $claim = $this->claimedCoupon();

        $this->postJson('/api/validator/redeem/code', ['code' => $claim->code], $this->asValidator())
            ->assertSuccessful()
            ->assertJsonPath('claim.status', 'redeemed');

        $this->assertSame('redeemed', $claim->fresh()->status);
        $this->assertDatabaseHas('redemption_logs', [
            'coupon_claim_id' => $claim->coupon_claim_id, 'action' => 'redeemed',
        ]);
    }

    public function test_un_cupon_ya_canjeado_no_se_canjea_dos_veces(): void
    {
        $claim = $this->claimedCoupon();

        $this->postJson('/api/validator/redeem/code', ['code' => $claim->code], $this->asValidator())
            ->assertSuccessful();

        $this->postJson('/api/validator/redeem/code', ['code' => $claim->code], $this->asValidator())
            ->assertStatus(422);
    }

    public function test_un_cupon_vencido_no_se_puede_canjear(): void
    {
        $claim = $this->claimedCoupon(null, ['claim_validity_hours' => 1]);
        $this->travel(2)->hours();

        $this->postJson('/api/validator/redeem/code', ['code' => $claim->code], $this->asValidator())
            ->assertStatus(422);
    }

    public function test_no_se_canjea_un_cupon_de_otro_negocio(): void
    {
        $otherOwner = $this->makeUser('Business');
        $otherBiz = Business::create([
            'business_id' => (string) Str::uuid(), 'owner_user_id' => $otherOwner->user_id,
            'category_id' => $this->category->category_id, 'city_id' => $this->city->city_id,
            'country_id' => $this->country->country_id, 'name' => 'Otro', 'status' => 'approved',
        ]);

        $coupon = Coupon::create([
            'coupon_id' => (string) Str::uuid(), 'business_id' => $otherBiz->business_id,
            'type' => 'discount', 'title' => 'Ajeno', 'discount_type' => 'percentage',
            'discount_value' => 10, 'ends_at' => now()->addWeek(), 'status' => Coupon::STATUS_ACTIVE,
            'published_at' => now(),
        ]);

        $user = $this->makeAppUser();
        $claim = $this->couponService->claim($coupon, $user);

        $this->postJson('/api/validator/redeem/code', ['code' => $claim->code], $this->asValidator())
            ->assertStatus(403);
    }

    // -----------------------------------------------------------------
    // Canje por QR dinámico
    // -----------------------------------------------------------------

    public function test_canje_exitoso_por_qr(): void
    {
        $claim = $this->claimedCoupon();
        $qr    = app(QrTokenService::class)->qrPayload($claim->coupon_claim_id);

        $this->postJson('/api/validator/redeem/qr', ['qr_payload' => $qr], $this->asValidator())
            ->assertSuccessful()
            ->assertJsonPath('claim.status', 'redeemed');
    }

    public function test_un_qr_expirado_no_sirve(): void
    {
        $claim = $this->claimedCoupon();
        $qr    = app(QrTokenService::class)->qrPayload($claim->coupon_claim_id);

        // Avanzar más de dos ventanas (>60s)
        $this->travel(90)->seconds();

        $this->postJson('/api/validator/redeem/qr', ['qr_payload' => $qr], $this->asValidator())
            ->assertStatus(401);
    }

    public function test_un_qr_manipulado_es_rechazado(): void
    {
        $claim = $this->claimedCoupon();

        $this->postJson('/api/validator/redeem/qr', [
            'qr_payload' => $claim->coupon_claim_id.'.firma_falsa_12345',
        ], $this->asValidator())->assertStatus(401);
    }

    // -----------------------------------------------------------------
    // Canje diferido
    // -----------------------------------------------------------------

    public function test_canje_diferido_se_registra_como_deferred(): void
    {
        $claim = $this->claimedCoupon();

        $this->postJson('/api/validator/redeem/deferred', [
            'code'         => $claim->code,
            'performed_at' => now()->subMinutes(10)->toIso8601String(),
        ], $this->asValidator())->assertSuccessful();

        $this->assertDatabaseHas('redemption_logs', [
            'coupon_claim_id' => $claim->coupon_claim_id, 'method' => 'deferred',
        ]);
    }

    // -----------------------------------------------------------------
    // Reversión
    // -----------------------------------------------------------------

    public function test_el_duenio_revierte_un_canje(): void
    {
        $claim = $this->claimedCoupon();
        app(RedemptionService::class)->redeemByCode($claim->code, $this->validator);

        $this->postJson("/api/claims/{$claim->coupon_claim_id}/reverse", [
            'reason' => 'El cliente cambió de opinión.',
        ], $this->asOwner())->assertSuccessful();

        $this->assertSame('cancelled', $claim->fresh()->status);
        $this->assertDatabaseHas('redemption_logs', [
            'coupon_claim_id' => $claim->coupon_claim_id, 'action' => 'reversed',
        ]);
    }

    public function test_la_reversion_caduca_a_las_24_horas(): void
    {
        $claim = $this->claimedCoupon();
        app(RedemptionService::class)->redeemByCode($claim->code, $this->validator);

        $this->travel(25)->hours();

        $this->postJson("/api/claims/{$claim->coupon_claim_id}/reverse", [
            'reason' => 'Demasiado tarde.',
        ], $this->asOwner())->assertStatus(422);
    }

    public function test_la_reversion_exige_motivo(): void
    {
        $claim = $this->claimedCoupon();
        app(RedemptionService::class)->redeemByCode($claim->code, $this->validator);

        $this->postJson("/api/claims/{$claim->coupon_claim_id}/reverse", [
            'reason' => 'ok',
        ], $this->asOwner())->assertStatus(422);
    }

    public function test_el_validador_no_puede_revertir(): void
    {
        $claim = $this->claimedCoupon();
        app(RedemptionService::class)->redeemByCode($claim->code, $this->validator);

        $this->postJson("/api/claims/{$claim->coupon_claim_id}/reverse", [
            'reason' => 'Intento del validador.',
        ], $this->asValidator())->assertStatus(403);
    }

    // -----------------------------------------------------------------
    // Acumulabilidad
    // -----------------------------------------------------------------

    public function test_la_flash_no_se_acumula_con_otro_canje_del_dia(): void
    {
        $user = $this->makeAppUser();

        // Primer canje normal
        $claim1 = $this->claimedCoupon($user);
        app(RedemptionService::class)->redeemByCode($claim1->code, $this->validator);

        // Segundo canje flash del mismo negocio
        $flash = $this->publishedCoupon([
            'type' => Coupon::TYPE_FLASH, 'flash_duration_minutes' => 120,
            'total_stock' => 10, 'proximity_radius_km' => 2,
        ]);
        $claim2 = $this->couponService->claim($flash->fresh(), $user);

        $this->postJson('/api/validator/redeem/code', ['code' => $claim2->code], $this->asValidator())
            ->assertStatus(422)
            ->assertJsonFragment(['error' => 'Las promociones flash no se combinan con otros bonos del mismo negocio.']);
    }

    public function test_un_bono_no_acumulable_no_se_combina(): void
    {
        $user = $this->makeAppUser();

        $claim1 = $this->claimedCoupon($user, ['is_cumulative' => false]);
        app(RedemptionService::class)->redeemByCode($claim1->code, $this->validator);

        $claim2 = $this->claimedCoupon($user);

        $this->postJson('/api/validator/redeem/code', ['code' => $claim2->code], $this->asValidator())
            ->assertStatus(422);
    }

    // -----------------------------------------------------------------
    // Gestión de validadores
    // -----------------------------------------------------------------

    public function test_el_duenio_crea_un_validador(): void
    {
        $this->postJson("/api/businesses/{$this->business->business_id}/validators", [
            'name' => 'Mesero Luis', 'email' => 'luis@mesero.test', 'password' => 'pass99',
            'business_branches_id' => $this->branch->business_branches_id,
        ], $this->asOwner())->assertCreated();
    }

    public function test_el_limite_de_validadores_por_sucursal_se_respeta(): void
    {
        for ($i = 0; $i < 3; $i++) {
            BranchValidator::create([
                'branch_validator_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id,
                'business_branches_id' => $this->branch->business_branches_id,
                'name' => "V$i", 'email' => "v{$i}@t.co", 'password' => 'p', 'active' => true,
            ]);
        }

        $this->postJson("/api/businesses/{$this->business->business_id}/validators", [
            'name' => 'Uno más', 'email' => 'extra@t.co', 'password' => 'pass99',
            'business_branches_id' => $this->branch->business_branches_id,
        ], $this->asOwner())->assertStatus(402);
    }

    // -----------------------------------------------------------------
    // QR del consumidor
    // -----------------------------------------------------------------

    public function test_el_consumidor_obtiene_su_qr_dinamico(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->claimedCoupon($user);

        $this->getJson("/api/app/claims/{$claim->coupon_claim_id}/qr", [
            'Authorization' => 'Bearer '.auth('app')->login($user),
        ])->assertSuccessful()->assertJsonStructure(['qr_payload', 'code', 'expires_in']);
    }

    public function test_otro_usuario_no_accede_al_qr_ajeno(): void
    {
        $ana  = $this->makeAppUser();
        $luis = $this->makeAppUser();
        $claim = $this->claimedCoupon($ana);

        $this->getJson("/api/app/claims/{$claim->coupon_claim_id}/qr", [
            'Authorization' => 'Bearer '.auth('app')->login($luis),
        ])->assertStatus(404);
    }
}
