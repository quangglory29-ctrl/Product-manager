<?php

use App\Http\Controllers\Api\Admin\RolePermissionController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Admin\UserRoleController;
use App\Models\User;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index'])
        ->middleware('permission:view products');

    Route::post('/', [ProductController::class, 'store'])
        ->middleware('permission:create product');

    Route::get('{product}', [ProductController::class, 'show'])
        ->middleware('permission:view products');

    Route::match(['put', 'post'], '{product}', [ProductController::class, 'update'])
        ->middleware('permission:update product');

    Route::delete('{product}', [ProductController::class, 'destroy'])
        ->middleware('permission:delete product');
});

Route::prefix('admin')->middleware('can:viewAny,' . User::class)->group(function () {
    Route::put('users/{user}/role', [UserRoleController::class, 'update']);

    Route::apiResource('users', AdminUserController::class)
        ->except(['store', 'show']);
});

Route::middleware('role:Super Admin')->prefix('admin')->group(function () {
    Route::get('roles-permissions', [RolePermissionController::class, 'index']);
    Route::put('roles/{role:name}/permissions', [RolePermissionController::class, 'update']);
});
