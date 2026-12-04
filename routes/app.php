<?php

use App\Http\Controllers\App\AppAuthController;
use App\Http\Controllers\App\AppCouponController;
use App\Http\Controllers\App\AppProfileController;
use App\Http\Controllers\App\AppReviewController;
use App\Http\Controllers\App\AccountDeletionController;
use App\Http\Controllers\App\FavoriteController;
use App\Http\Controllers\App\QrController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API del usuario final (consumidor) — Prefijo /api/app
|--------------------------------------------------------------------------
*/

// ── Públicas ──
Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AppAuthController::class, 'register']);
    Route::post('/login', [AppAuthController::class, 'login']);
    Route::post('/login/code', [AppAuthController::class, 'loginWithCode']);
});

Route::post('/login/request-code', [AppAuthController::class, 'requestCode'])
    ->middleware('throttle:4,1');

// ── Autenticadas ──
Route::middleware('jwt.app')->group(function () {

    // Sesión
    Route::get('/me', [AppAuthController::class, 'me']);
    Route::post('/logout', [AppAuthController::class, 'logout']);
    Route::post('/refresh', [AppAuthController::class, 'refresh']);

    // Perfil
    Route::put('/profile', [AppProfileController::class, 'update']);
    Route::post('/profile/password', [AppProfileController::class, 'updatePassword']);
    Route::put('/profile/categories', [AppProfileController::class, 'updateCategories']);
    Route::put('/profile/preferences', [AppProfileController::class, 'updatePreferences']);

    // Dispositivos push
    Route::post('/devices', [AppProfileController::class, 'registerDevice']);
    Route::delete('/devices', [AppProfileController::class, 'removeDevice']);

    // Verificación de celular
    Route::post('/phone/request-code', [AppProfileController::class, 'requestPhoneCode'])->middleware('throttle:4,1');
    Route::post('/phone/confirm', [AppProfileController::class, 'confirmPhone'])->middleware('throttle:10,1');

    // Favoritos
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::get('/favorites/{businessId}/check', [FavoriteController::class, 'check']);
    Route::delete('/favorites/{businessId}', [FavoriteController::class, 'destroy']);

    // Feed de bonos y reclamo
    Route::get('/coupons', [AppCouponController::class, 'index']);
    Route::get('/coupons/{couponId}', [AppCouponController::class, 'show']);
    Route::post('/coupons/{couponId}/claim', [AppCouponController::class, 'claim'])->middleware('throttle:20,1');

    // Mis bonos
    Route::get('/claims', [AppCouponController::class, 'myClaims']);
    Route::get('/claims/summary', [AppCouponController::class, 'summary']);
    Route::get('/claims/{claimId}', [AppCouponController::class, 'showClaim']);
    Route::delete('/claims/{claimId}', [AppCouponController::class, 'returnClaim']);

    // QR dinámico
    Route::get('/claims/{claimId}/qr', [QrController::class, 'generate']);

    // Reseñas
    Route::post('/reviews', [AppReviewController::class, 'store']);
    Route::get('/reviews/mine', [AppReviewController::class, 'myReviews']);

    // Encuestas
    Route::get('/surveys/pending', [AppReviewController::class, 'pendingSurveys']);
    Route::post('/surveys/{surveyId}/answer', [AppReviewController::class, 'answerSurvey']);

    // Eliminación de cuenta
    Route::post('/account/delete', [AccountDeletionController::class, 'request']);
    Route::post('/account/delete/cancel', [AccountDeletionController::class, 'cancel']);
    Route::get('/account/delete/status', [AccountDeletionController::class, 'status']);
});
