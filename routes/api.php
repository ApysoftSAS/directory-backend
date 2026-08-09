<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\VerifiedReviewBusinessController;
use App\Http\Controllers\PopupController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\ResetPasswordController;
use App\Http\Controllers\CustomerRegistrationController;
use App\Http\Controllers\BusinessRegistrationController;
use App\Http\Controllers\SiteConfigController;
use App\Http\Controllers\CategoriesInteractionsController;
use App\Http\Controllers\TagsController;
use App\Http\Controllers\BannerSiteController;
use App\Http\Controllers\BusinessBranchesController;
use App\Http\Controllers\BusinessSubscriptionsController;
use App\Http\Controllers\PlansController;
use App\Http\Controllers\WompiController;
use App\Http\Controllers\SubscriptionActivationLogsController;
/*Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
*/

//Route::middleware(['jwt.verify'])->post('/user/update-password', [UserController::class, 'updatePassword']);
Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/forgot-password', [ForgotPasswordController::class, 'forgot']);
Route::post('/validate-reset-token', [ForgotPasswordController::class, 'validateResetToken']);
Route::post('/reset-password',  [ResetPasswordController::class, 'reset']);
Route::post('/customer-registrations', [CustomerRegistrationController::class, 'store']);
Route::get('/countries', [CountryController::class, 'index', 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/preregister-businesses', [BusinessRegistrationController::class, 'store']);
Route::get('/categories-businesses', [CategoryController::class, 'indexAndBusinesses']);
Route::get('/site-configs-active', [SiteConfigController::class, 'getActive']);
Route::get('/business/paginated', [BusinessController::class, 'paginated']);
Route::get('/categories-interaction', [CategoriesInteractionsController::class, 'index']);
Route::patch('/category-interactions/{id}/increment', [CategoriesInteractionsController::class, 'incrementCount']);
Route::get('/businesses/tags/{tagId}', [BusinessController::class, 'indexTags']);
Route::get('/tags', [TagsController::class, 'index']);
Route::get('/banner-site/{location}', [BannerSiteController::class, 'getByLocation']);
Route::get('/popups', [PopupController::class, 'index']);
Route::get('/businesses/{businessId}', [BusinessController::class, 'show']);
Route::apiResource('/verified-reviews-business', VerifiedReviewBusinessController::class);
//
Route::get('/businesses-branches/{businessId}', [BusinessBranchesController::class, 'getByBusinessId']);
Route::get('/dashboard/stats', [BusinessController::class, 'reportOverview']);

// Todo lo protegido
Route::middleware(['jwt.verify'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
    // CRUD completo para usuarios
    Route::apiResource('users', UserController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::apiResource('businesses', BusinessController::class);
    Route::apiResource('categories', CategoryController::class)->only(['store', 'update', 'destroy', 'show']);
    Route::apiResource('reviews', ReviewController::class);
    Route::get('/reviews/business/{business_id}', [ReviewController::class, 'reviewsByBusiness']);
    Route::apiResource('/popups', PopupController::class)->only(['store', 'update', 'show', 'destroy']);
    Route::apiResource('/cities', CityController::class);
    // Route::apiResource('customer-registrations', CustomerRegistrationController::class)->only(['index', 'show', 'destroy']);
    Route::apiResource('countries', CountryController::class)->only(['destroy']);
    Route::apiResource('/preregister-businesses', BusinessRegistrationController::class)->only(['index', 'update', 'destroy', 'show']);
    Route::apiResource('/site-configs', SiteConfigController::class)->only(['index', 'store', 'update', 'show', 'destroy']);
    Route::apiResource('/businesses-branches', BusinessBranchesController::class);
    Route::get('/business/by-status/{status}', [BusinessRegistrationController::class, 'getByStatus']);
    Route::get('/business/filters', [BusinessRegistrationController::class, 'getByFilters']);
    Route::post('/pre-register-business/{id}/approve', [BusinessRegistrationController::class, 'approve']);
    Route::post('/pre-register-business/{id}/reject', [BusinessRegistrationController::class, 'reject']);
    Route::post('/business/{id}/stand-out', [BusinessController::class, 'standOut']);
    Route::post('/business/{id}/premium', [BusinessController::class, 'premium']);
    Route::post('/business/{id}/reject', [BusinessController::class, 'reject']);
    Route::post('/subscription-logs', [SubscriptionActivationLogsController::class, 'store']);
});
//apis que deben ir en gaurdar
    Route::apiResource('/preregister-businesses', BusinessRegistrationController::class)->only(['index', 'update', 'destroy', 'show']);
    Route::get('/dashboard/stats/premium', [
        BusinessSubscriptionsController::class,
        'premiumStats'
    ]);
    Route::get('/dashboard/premium/paginate', [
        BusinessSubscriptionsController::class,
        'paginatedPremium'
    ]);

Route::apiResource('/dashboard/plans', PlansController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
Route::get('/dashboard/plans-general', [
        PlansController::class,
        'indexAll'
    ]);

// Ruta para que React pida la firma
Route::post('/wompi/signature', [WompiController::class, 'generateSignature']);

// Ruta para el Webhook (Wompi notificando al server)
Route::post('/wompi/webhook', [WompiController::class, 'handleWebhook']);
Route::get('/wompi/check-email', [WompiController::class, 'checkBusinessEmail']);
