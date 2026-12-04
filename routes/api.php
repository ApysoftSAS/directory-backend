<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BannerSiteController;
use App\Http\Controllers\BusinessBranchesController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\BusinessRegistrationController;
use App\Http\Controllers\BusinessSubscriptionsController;
use App\Http\Controllers\CategoriesInteractionsController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CustomerRegistrationController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\PlansController;
use App\Http\Controllers\PopupController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SiteConfigController;
use App\Http\Controllers\SubscriptionActivationLogsController;
use App\Http\Controllers\TagsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifiedReviewBusinessController;
use App\Http\Controllers\WompiController;

/*
|--------------------------------------------------------------------------
| Rutas de la API
|--------------------------------------------------------------------------
|
| Organizacion:
|   1. Publicas            - sin token
|   2. Autenticadas        - cualquier usuario con sesion valida
|   3. Negocio             - rol Business, limitado a lo propio via policies
|   4. Registrador         - rol Register_Business
|   5. Administracion      - rol Admin
|
| Regla: ninguna ruta queda fuera de un grupo. Si una ruta nueva no encaja en
| ningun bloque, es senal de que falta decidir quien puede llamarla, no de que
| deba ir suelta al final del archivo.
|
*/

/*
|--------------------------------------------------------------------------
| 1. Publicas
|--------------------------------------------------------------------------
*/

// Autenticacion. throttle limita los intentos por IP y evita fuerza bruta
// incluso antes de llegar al contador de failed_attempts del usuario.
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'forgot']);
    Route::post('/validate-reset-token', [ForgotPasswordController::class, 'validateResetToken']);
    Route::post('/reset-password', [ResetPasswordController::class, 'reset']);
});

// Captacion. Mas restrictivo: son formularios publicos que escriben en base.
Route::middleware('throttle:5,1')->group(function () {
    Route::post('/customer-registrations', [CustomerRegistrationController::class, 'store']);
    Route::post('/preregister-businesses', [BusinessRegistrationController::class, 'store']);
});

// Catalogos y contenido del directorio publico.
Route::get('/countries', [CountryController::class, 'index']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories-businesses', [CategoryController::class, 'indexAndBusinesses']);
Route::get('/categories-interaction', [CategoriesInteractionsController::class, 'index']);
Route::patch('/category-interactions/{id}/increment', [CategoriesInteractionsController::class, 'incrementCount'])
    ->middleware('throttle:60,1');
Route::get('/tags', [TagsController::class, 'index']);
Route::get('/site-configs-active', [SiteConfigController::class, 'getActive']);
Route::get('/banner-site/{location}', [BannerSiteController::class, 'getByLocation']);
Route::get('/popups', [PopupController::class, 'index']);

// Directorio de negocios.
Route::get('/business/paginated', [BusinessController::class, 'paginated']);
Route::get('/businesses/tags/{tagId}', [BusinessController::class, 'indexTags']);
Route::get('/businesses/{businessId}', [BusinessController::class, 'show']);
Route::get('/businesses-branches/{businessId}', [BusinessBranchesController::class, 'getByBusinessId']);

// Planes visibles en la landing comercial. Solo lectura.
Route::get('/plans', [PlansController::class, 'index']);
Route::get('/plans/{plan}', [PlansController::class, 'show']);

// Resenas verificadas: leer es publico, escribir no.
Route::get('/verified-reviews-business', [VerifiedReviewBusinessController::class, 'index']);
Route::get('/verified-reviews-business/{id}', [VerifiedReviewBusinessController::class, 'show']);

/*
|--------------------------------------------------------------------------
| Pasarela de pago (Wompi)
|--------------------------------------------------------------------------
|
| El webhook lo llama Wompi, no un usuario: no puede exigir JWT. Su
| autenticidad se valida dentro del controlador con la firma de integridad.
|
| check-email quedaba publico y respondia si un correo estaba registrado, con
| que plan y cuantos dias le restan. Eso permite enumerar clientes. Se limita
| por IP y deberia devolver solo lo minimo necesario para el checkout.
|
*/
Route::post('/wompi/webhook', [WompiController::class, 'handleWebhook']);
Route::post('/wompi/signature', [WompiController::class, 'generateSignature'])
    ->middleware('throttle:20,1');
Route::get('/wompi/check-email', [WompiController::class, 'checkBusinessEmail'])
    ->middleware('throttle:10,1');

/*
|--------------------------------------------------------------------------
| 2. Autenticadas - cualquier rol
|--------------------------------------------------------------------------
*/
Route::middleware('jwt.verify')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
});

/*
|--------------------------------------------------------------------------
| 3. Negocio - rol Business
|--------------------------------------------------------------------------
|
| El rol abre la puerta; la policy decide sobre que registro concreto puede
| actuar. Ambos controles son necesarios: sin policy, cualquier negocio
| autenticado podria editar el negocio de otro pasando su business_id.
|
*/
Route::middleware(['jwt.verify', 'role:Business,Admin'])->group(function () {
    Route::apiResource('businesses', BusinessController::class)
        ->only(['show', 'update']);

    Route::apiResource('/businesses-branches', BusinessBranchesController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    Route::get('/reviews/business/{business_id}', [ReviewController::class, 'reviewsByBusiness']);
});

/*
|--------------------------------------------------------------------------
| 4. Registrador - rol Register_Business
|--------------------------------------------------------------------------
*/
Route::middleware(['jwt.verify', 'role:Register_Business,Admin'])->group(function () {
    Route::apiResource('/preregister-businesses', BusinessRegistrationController::class)
        ->only(['index', 'show', 'update', 'destroy']);

    Route::get('/business/by-status/{status}', [BusinessRegistrationController::class, 'getByStatus']);
    Route::get('/business/filters', [BusinessRegistrationController::class, 'getByFilters']);

    Route::post('/pre-register-business/{id}/approve', [BusinessRegistrationController::class, 'approve']);
    Route::post('/pre-register-business/{id}/reject', [BusinessRegistrationController::class, 'reject']);

    Route::post('/business/{id}/stand-out', [BusinessController::class, 'standOut']);
    Route::post('/business/{id}/premium', [BusinessController::class, 'premium']);
    Route::post('/business/{id}/reject', [BusinessController::class, 'reject']);
});

/*
|--------------------------------------------------------------------------
| 5. Administracion - rol Admin
|--------------------------------------------------------------------------
*/
Route::middleware(['jwt.verify', 'role:Admin'])->group(function () {

    // Usuarios y accesos
    Route::apiResource('users', UserController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    // Alta y baja de negocios
    Route::apiResource('businesses', BusinessController::class)
        ->only(['index', 'store', 'destroy']);

    // Catalogos
    Route::apiResource('categories', CategoryController::class)
        ->only(['show', 'store', 'update', 'destroy']);
    Route::apiResource('/cities', CityController::class);
    Route::apiResource('countries', CountryController::class)->only(['store', 'update', 'destroy']);

    // Contenido del sitio
    Route::apiResource('/popups', PopupController::class)->only(['show', 'store', 'update', 'destroy']);
    Route::apiResource('/site-configs', SiteConfigController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);

    // Resenas
    Route::apiResource('reviews', ReviewController::class);
    Route::apiResource('/verified-reviews-business', VerifiedReviewBusinessController::class)
        ->only(['store', 'update', 'destroy']);

    // Planes: crear, editar y borrar. Antes estaba fuera de todo grupo y
    // cualquiera sin token podia modificar precios.
    Route::apiResource('/dashboard/plans', PlansController::class)
        ->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::get('/dashboard/plans-general', [PlansController::class, 'indexAll']);

    // Metricas. Antes tambien eran publicas.
    Route::get('/dashboard/stats', [BusinessController::class, 'reportOverview']);
    Route::get('/dashboard/stats/premium', [BusinessSubscriptionsController::class, 'premiumStats']);
    Route::get('/dashboard/premium/paginate', [BusinessSubscriptionsController::class, 'paginatedPremium']);

    // Suscripciones
    Route::post('/subscription-logs', [SubscriptionActivationLogsController::class, 'store']);
});

/*
|--------------------------------------------------------------------------
| Fases 2–7: Bonos, canje, notificaciones, reseñas, analítica
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\PublicCouponController;
use App\Http\Controllers\PublicReviewController;
use App\Http\Controllers\Business\CouponController;
use App\Http\Controllers\Business\ValidatorController;
use App\Http\Controllers\Business\RedemptionController;
use App\Http\Controllers\Business\NotificationCampaignController;
use App\Http\Controllers\Business\BusinessReviewController;
use App\Http\Controllers\Business\AnalyticsController;
use App\Http\Controllers\Admin\PlatformSettingController;
use App\Http\Controllers\Admin\NotificationTemplateController;
use App\Http\Controllers\Admin\ReviewModerationController;

// ── Públicas ──
Route::get('/coupons/public', [PublicCouponController::class, 'index']);
Route::get('/businesses/{businessId}/coupons/public', [PublicCouponController::class, 'byBusiness']);
Route::get('/businesses/{businessId}/reviews', [PublicReviewController::class, 'byBusiness']);

// ── Validador de sucursal ──
Route::prefix('validator')->middleware('throttle:10,1')->group(function () {
    Route::post('/login', [RedemptionController::class, 'login']);
});
Route::prefix('validator')->middleware('jwt.validator')->group(function () {
    Route::get('/me', [RedemptionController::class, 'me']);
    Route::post('/logout', [RedemptionController::class, 'logout']);
    Route::post('/redeem/code', [RedemptionController::class, 'redeemByCode']);
    Route::post('/redeem/qr', [RedemptionController::class, 'redeemByQr']);
    Route::post('/redeem/deferred', [RedemptionController::class, 'redeemDeferred']);
    Route::get('/history', [RedemptionController::class, 'history']);
});

// ── Negocio (autenticado) ──
Route::middleware(['jwt.verify', 'role:Business,Admin'])->group(function () {
    // Bonos
    Route::get('/businesses/{businessId}/coupons', [CouponController::class, 'index']);
    Route::post('/businesses/{businessId}/coupons', [CouponController::class, 'store']);
    Route::get('/businesses/{businessId}/coupons/quota', [CouponController::class, 'quota']);
    Route::get('/coupons/{couponId}', [CouponController::class, 'show']);
    Route::put('/coupons/{couponId}', [CouponController::class, 'update']);
    Route::delete('/coupons/{couponId}', [CouponController::class, 'destroy']);
    Route::get('/coupons/{couponId}/stats', [CouponController::class, 'stats']);
    Route::post('/coupons/{couponId}/publish', [CouponController::class, 'publish']);
    Route::post('/coupons/{couponId}/pause', [CouponController::class, 'pause']);
    Route::post('/coupons/{couponId}/resume', [CouponController::class, 'resume']);
    Route::post('/coupons/{couponId}/cancel', [CouponController::class, 'cancel']);

    // Validadores
    Route::get('/businesses/{businessId}/validators', [ValidatorController::class, 'index']);
    Route::post('/businesses/{businessId}/validators', [ValidatorController::class, 'store']);
    Route::put('/validators/{validatorId}', [ValidatorController::class, 'update']);
    Route::delete('/validators/{validatorId}', [ValidatorController::class, 'destroy']);

    // Reversión de canje
    Route::post('/claims/{claimId}/reverse', [RedemptionController::class, 'reverse']);

    // Notificaciones
    Route::get('/businesses/{businessId}/campaigns', [NotificationCampaignController::class, 'index']);
    Route::post('/businesses/{businessId}/campaigns', [NotificationCampaignController::class, 'store']);
    Route::get('/businesses/{businessId}/campaigns/quota', [NotificationCampaignController::class, 'quota']);
    Route::get('/campaigns/{campaignId}', [NotificationCampaignController::class, 'show']);
    Route::post('/campaigns/{campaignId}/cancel', [NotificationCampaignController::class, 'cancel']);
    Route::get('/notification-templates', [NotificationCampaignController::class, 'templates']);

    // Reseñas
    Route::get('/businesses/{businessId}/reviews/manage', [BusinessReviewController::class, 'index']);
    Route::post('/reviews/{reviewId}/reply', [BusinessReviewController::class, 'reply']);
    Route::post('/reviews/{reviewId}/report', [BusinessReviewController::class, 'report']);

    // Analítica
    Route::get('/businesses/{businessId}/analytics', [AnalyticsController::class, 'dashboard']);
});

// ── Admin ──
Route::middleware(['jwt.verify', 'role:Admin'])->group(function () {
    Route::get('/platform-settings', [PlatformSettingController::class, 'index']);
    Route::put('/platform-settings', [PlatformSettingController::class, 'update']);
    Route::post('/platform-settings/clear', [PlatformSettingController::class, 'clear']);
    Route::post('/platform-settings/sms/test', [PlatformSettingController::class, 'testSms'])->middleware('throttle:5,1');

    Route::apiResource('/admin/notification-templates', NotificationTemplateController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/reviews/reported', [ReviewModerationController::class, 'reported']);
    Route::post('/reviews/{reviewId}/moderate', [ReviewModerationController::class, 'moderate']);
});

// ── App del consumidor ──
Route::prefix('app')->group(base_path('routes/app.php'));
