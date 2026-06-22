<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\MeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Api\Payment\PaymentWebhookController;
use App\Http\Controllers\Api\Shop\OrderController;
use App\Http\Controllers\Api\Social\ChatController;
use App\Http\Controllers\Api\User\ProfileController;

Route::get('/test', function () {
    return response()->json(['message' => 'Hello, World!']);
});

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale'])
    ->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('register', [RegisterController::class, 'store']);
            Route::get('confirm-email', [RegisterController::class, 'confirmEmail']);
            Route::post('login', [LoginController::class, 'store']);
            Route::post('forgot-password', [ForgotPasswordController::class, 'store']);
            Route::post('reset-password', [ResetPasswordController::class, 'store']);
        });

        Route::middleware('auth:sanctum')->group(function () {
            Route::get('auth/me', [MeController::class, 'show']);
            Route::post('auth/logout', [LoginController::class, 'destroy']);

            require __DIR__ . '/partials/v1_product_admin.php';

            // Profile routes
            Route::get('profile', [ProfileController::class, 'show']);
            Route::post('profile', [ProfileController::class, 'update']);
            Route::post('profile/password', [ProfileController::class, 'updatePassword']);
        });

        Route::get('orders/paypal/return', [OrderController::class, 'paypalReturn']);
        Route::get('orders/paypal/cancel', [OrderController::class, 'paypalCancel']);
    });

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale'])
    ->group(function () {
        Route::post('webhooks/stripe', [PaymentWebhookController::class, 'stripe']);
        Route::post('webhooks/paypal', [PaymentWebhookController::class, 'paypal']);
    });

