<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ReviewController;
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
Route::get('/countries', [CountryController::class, 'index','show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::post('/preregister-businesses', [BusinessRegistrationController::class, 'store']);
Route::get('/categories-businesses', [CategoryController::class, 'indexAndBusinesses']);
Route::get('/site-configs-active', [SiteConfigController::class, 'getActive']);
Route::get('/business/paginated', [BusinessController::class, 'paginated']);
Route::get('/categories-interaction', [CategoriesInteractionsController::class, 'index']);
Route::patch('/category-interactions/{id}/increment', [CategoriesInteractionsController::class, 'incrementCount']);
Route::get('/businesses/tags/{tagId}', [BusinessController::class, 'indexTags']);
Route::get('/tags', [TagsController::class, 'index']);

// Todo lo protegido
Route::middleware(['jwt.verify'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/user/update-password', [UserController::class, 'updatePassword']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    Route::apiResource('businesses', BusinessController::class);
    Route::apiResource('categories', CategoryController::class)->only(['store','update','destroy','show']);
    Route::apiResource('reviews', ReviewController::class);
    Route::get('reviews/business/{business_id}', [ReviewController::class, 'reviewsByBusiness']);
    Route::apiResource('popups', PopupController::class);
    Route::apiResource('cities', CityController::class);
   // Route::apiResource('customer-registrations', CustomerRegistrationController::class)->only(['index', 'show', 'destroy']);
    Route::apiResource('countries', CountryController::class)->only(['destroy']);
    Route::apiResource('/preregister-businesses', BusinessRegistrationController::class)->only(['index','update','destroy','show']);
    Route::apiResource('site-configs', SiteConfigController::class)->only(['index','store','update','show','destroy']);
});
        


