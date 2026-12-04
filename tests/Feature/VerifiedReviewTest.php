<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\AppUserPreference;
use App\Models\Business;
use App\Models\BusinessBranches;
use App\Models\BusinessRating;
use App\Models\BusinessSubscriptions;
use App\Models\BranchValidator;
use App\Models\Category;
use App\Models\City;
use App\Models\Coupon;
use App\Models\CouponClaim;
use App\Models\Country;
use App\Models\Plans;
use App\Models\Role;
use App\Models\SatisfactionSurvey;
use App\Models\User;
use App\Models\UserRole;
use App\Models\VerifiedReview;
use App\Services\CouponService;
use App\Services\RedemptionService;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class VerifiedReviewTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;
    private User $owner;
    private BranchValidator $validator;
    private CouponService $couponService;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $country  = Country::create(['name' => 'Colombia']);
        $city     = City::create(['name' => 'Yopal', 'country_id' => $country->country_id]);
        $category = Category::create(['name' => 'Comida']);

        $this->owner = User::create(['name' => 'Owner', 'email' => 'own@t.co', 'password' => 'p', 'status' => 'active']);
        $role = Role::firstOrCreate(['name' => 'Business'], ['description' => 'Business', 'active' => true]);
        UserRole::create(['user_role_id' => (string) Str::uuid(), 'user_id' => $this->owner->user_id, 'role_id' => $role->role_id]);

        $plan = Plans::create(['plan_id' => (string) Str::uuid(), 'code' => 'pro', 'name' => 'Pro', 'price' => 30000, 'duration_days' => 30, 'status' => true, 'max_active_coupons' => 100, 'max_validators_per_branch' => 3]);
        $this->business = Business::create(['business_id' => (string) Str::uuid(), 'owner_user_id' => $this->owner->user_id, 'category_id' => $category->category_id, 'city_id' => $city->city_id, 'country_id' => $country->country_id, 'name' => 'Restaurante', 'status' => 'approved']);
        BusinessSubscriptions::create(['subscription_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id, 'plan_id' => $plan->plan_id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth(), 'active' => true]);

        $branch = BusinessBranches::create(['business_branches_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id, 'name' => 'Centro', 'city_id' => $city->city_id, 'country_id' => $country->country_id]);
        $this->validator = BranchValidator::create(['branch_validator_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id, 'business_branches_id' => $branch->business_branches_id, 'name' => 'Ana', 'email' => 'ana@v.co', 'password' => 'p', 'active' => true]);

        $this->business = $this->business->fresh();
        $this->couponService = app(CouponService::class);
    }

    private function makeAppUser(): AppUser
    {
        $user = AppUser::create(['name' => 'C'.Str::random(4), 'email' => Str::random(8).'@u.test', 'phone' => '300'.random_int(1000000, 9999999), 'status' => 'active']);
        AppUserPreference::create(['app_user_preference_id' => (string) Str::uuid(), 'app_user_id' => $user->app_user_id, 'accepts_app_push' => true, 'accepts_email' => true, 'opted_out' => false]);
        return $user;
    }

    private function redeemedClaim(?AppUser $user = null): CouponClaim
    {
        $user ??= $this->makeAppUser();
        $coupon = Coupon::create(['coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id, 'type' => 'discount', 'title' => 'Bono', 'discount_type' => 'percentage', 'discount_value' => 20, 'ends_at' => now()->addWeek(), 'status' => Coupon::STATUS_DRAFT]);
        $this->couponService->publish($coupon);
        $claim = $this->couponService->claim($coupon->fresh(), $user);
        app(RedemptionService::class)->redeemByCode($claim->code, $this->validator);
        return $claim->fresh();
    }

    private function asAppUser(AppUser $user): array { return ['Authorization' => 'Bearer '.auth('app')->login($user)]; }
    private function asOwner(): array { return ['Authorization' => 'Bearer '.JWTAuth::fromUser($this->owner)]; }

    // --- Solo quien canjeo puede calificar ---

    public function test_un_usuario_que_canjeo_puede_dejar_resena(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);

        $this->postJson('/api/app/reviews', [
            'coupon_claim_id' => $claim->coupon_claim_id,
            'rating' => 5, 'comment' => 'Excelente servicio.',
        ], $this->asAppUser($user))
            ->assertCreated()
            ->assertJsonPath('review.rating', 5);

        $this->assertDatabaseHas('verified_reviews', ['coupon_claim_id' => $claim->coupon_claim_id, 'visible' => true]);
    }

    public function test_un_usuario_que_no_canjeo_no_puede_calificar(): void
    {
        $user = $this->makeAppUser();
        $otherUser = $this->makeAppUser();
        $claim = $this->redeemedClaim($otherUser);

        $this->postJson('/api/app/reviews', [
            'coupon_claim_id' => $claim->coupon_claim_id,
            'rating' => 1, 'comment' => 'No estuve ahí.',
        ], $this->asAppUser($user))->assertStatus(404); // findOrFail con scope de usuario
    }

    public function test_un_cupon_no_canjeado_no_permite_resena(): void
    {
        $user = $this->makeAppUser();
        $coupon = Coupon::create(['coupon_id' => (string) Str::uuid(), 'business_id' => $this->business->business_id, 'type' => 'discount', 'title' => 'B', 'discount_type' => 'percentage', 'discount_value' => 10, 'ends_at' => now()->addWeek(), 'status' => Coupon::STATUS_DRAFT]);
        $this->couponService->publish($coupon);
        $claim = $this->couponService->claim($coupon->fresh(), $user);

        $this->postJson('/api/app/reviews', [
            'coupon_claim_id' => $claim->coupon_claim_id,
            'rating' => 4,
        ], $this->asAppUser($user))->assertStatus(422);
    }

    public function test_no_se_puede_resenar_dos_veces_el_mismo_canje(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);

        $this->postJson('/api/app/reviews', ['coupon_claim_id' => $claim->coupon_claim_id, 'rating' => 5], $this->asAppUser($user))->assertCreated();
        $this->postJson('/api/app/reviews', ['coupon_claim_id' => $claim->coupon_claim_id, 'rating' => 1], $this->asAppUser($user))->assertStatus(422);
    }

    // --- Calificacion del directorio ---

    public function test_la_calificacion_se_calcula_solo_con_resenas_visibles(): void
    {
        $u1 = $this->makeAppUser();
        $u2 = $this->makeAppUser();

        $c1 = $this->redeemedClaim($u1);
        $c2 = $this->redeemedClaim($u2);

        $svc = app(ReviewService::class);
        $r1 = $svc->createReview($c1, $u1, 5, 'Genial');
        $r2 = $svc->createReview($c2, $u2, 1, 'Malo');

        // Promedio: (5+1)/2 = 3
        $rating = BusinessRating::where('business_id', $this->business->business_id)->first();
        $this->assertEquals(3, (int) $rating->average_rating);

        // Ocultar la mala: promedio sube a 5
        $admin = User::create(['name' => 'Admin', 'email' => 'a@t.co', 'password' => 'p', 'status' => 'active']);
        $svc->moderate($r2, false, $admin->user_id, 'Contenido inapropiado');

        $rating = BusinessRating::where('business_id', $this->business->business_id)->first();
        $this->assertEquals(5, (int) $rating->average_rating);
        $this->assertSame(1, (int) $rating->review_count);
    }

    // --- Negocio ---

    public function test_el_negocio_responde_una_resena(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);
        app(ReviewService::class)->createReview($claim, $user, 4, 'Bien');

        $review = VerifiedReview::where('coupon_claim_id', $claim->coupon_claim_id)->first();

        $this->postJson("/api/reviews/{$review->verified_review_id}/reply", [
            'reply' => '¡Gracias por visitarnos!',
        ], $this->asOwner())->assertSuccessful();

        $this->assertNotNull($review->fresh()->business_reply);
    }

    public function test_el_negocio_no_puede_eliminar_una_resena(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);
        app(ReviewService::class)->createReview($claim, $user, 2, 'Regular');

        $review = VerifiedReview::where('coupon_claim_id', $claim->coupon_claim_id)->first();

        // No hay endpoint de delete — solo puede reportar
        $this->deleteJson("/api/reviews/{$review->verified_review_id}", [], $this->asOwner())
            ->assertStatus(405); // Method not allowed
    }

    // --- Encuesta ---

    public function test_la_encuesta_se_convierte_en_resena_al_responder(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);

        $survey = app(ReviewService::class)->createSurvey($claim);

        $this->postJson("/api/app/surveys/{$survey->satisfaction_survey_id}/answer", [
            'score' => 4, 'feedback' => 'Muy bueno, volvería.',
        ], $this->asAppUser($user))->assertSuccessful();

        $this->assertDatabaseHas('verified_reviews', [
            'coupon_claim_id' => $claim->coupon_claim_id,
            'rating' => 4, 'comment' => 'Muy bueno, volvería.',
        ]);
    }

    // --- Directorio publico ---

    public function test_las_resenas_publicas_no_exponen_datos_privados(): void
    {
        $user = $this->makeAppUser();
        $claim = $this->redeemedClaim($user);
        app(ReviewService::class)->createReview($claim, $user, 5, 'Top');

        $response = $this->getJson("/api/businesses/{$this->business->business_id}/reviews");

        $response->assertSuccessful();
        $review = $response->json('reviews.data.0');

        // Debe mostrar nombre pero NO correo, teléfono ni app_user_id
        $this->assertArrayHasKey('user_name', $review);
        $this->assertArrayNotHasKey('app_user_id', $review);
        $this->assertArrayNotHasKey('email', $review);
    }
}
