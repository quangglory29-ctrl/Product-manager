<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use App\Http\Controllers\Api\V1\Admin\UserRoleController;
use App\Http\Controllers\Api\V1\Admin\RolePermissionController;

Route::get('/', function () {
    return redirect('/vi/products');
});

Route::redirect('/products', '/vi/products');

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale', 'auth'])
    ->group(function () {
        Route::view('/products', 'products')->name('products.index');
    });

Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
Route::get('/confirm-email', [RegisterController::class, 'confirmEmail'])->name('confirm.email');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');

Route::middleware('auth')->get('/me', function (Request $request) {
    $user = $request->user();

    return response()->json([
        'message' => 'Current user retrieved successfully.',
        'data' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
        ],
    ]);
});

Route::prefix('web-api/V1/{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale', 'auth'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->group(function () {
        Route::get('products', [ProductController::class, 'index'])
            ->middleware('permission:view products');

        Route::post('products', [ProductController::class, 'store'])
            ->middleware('permission:create product');

        Route::get('products/{product}', [ProductController::class, 'show'])
            ->middleware('permission:view products');

        Route::put('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:update product');

        Route::post('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:update product');

        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:delete product');
        Route::get('admin/roles-permissions', [RolePermissionController::class, 'index'])
            ->middleware('role:Admin');

        Route::put('admin/roles/{role:name}/permissions', [RolePermissionController::class, 'update'])
            ->middleware('role:Admin');

        Route::put('admin/users/{user}/role', [UserRoleController::class, 'update'])
            ->middleware('role:Admin');

    });

Route::get('/login', function () {
    return view('products');
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return view('products');
})->name('password.reset');

