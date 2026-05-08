<?php

use App\Models\Product;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\Admin\UserRoleController;
use App\Http\Controllers\Api\V1\Admin\RolePermissionController;
use App\Http\Controllers\Api\V1\Auth\MeController;

Route::get('/test', function () {
    return response()->json(['message' => 'Hello, World!']);
});

Route::prefix('V1/{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale', 'auth'])
    ->group(function () {
        Route::get('products', [ProductController::class, 'index'])
            ->middleware('permission:view products');

        Route::post('products', [ProductController::class, 'store'])
            ->middleware('permission:create product');

        Route::get('products/{product}', [ProductController::class, 'show'])
            ->middleware('permission:view products');

        Route::put('products/{product}', [ProductController::class, 'update'])
            ->middleware('permission:update product');

        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('permission:delete product');
        Route::put('admin/users/{user}/role', [UserRoleController::class, 'update'])
            ->middleware('role:Admin');
        Route::get('admin/roles-permissions', [RolePermissionController::class, 'index'])
            ->middleware('role:Admin');
        Route::put('admin/roles/{role:name}/permissions', [RolePermissionController::class, 'update'])
            ->middleware('role:Admin');
        Route::get('me', [MeController::class, 'show']);
    });

