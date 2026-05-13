<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;

Route::get('/test', function () {
    return response()->json(['message' => 'Hello, World!']);
});

Route::prefix('V1/{locale}')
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
        });
    });
