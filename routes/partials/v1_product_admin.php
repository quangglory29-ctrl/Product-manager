<?php

use App\Http\Controllers\Api\Admin\RolePermissionController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Admin\UserRoleController;
use App\Models\User;
use App\Http\Controllers\Api\Shop\ProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Shop\ProductExportController;
use App\Http\Controllers\Api\Shop\ProductPdfController;
use App\Http\Controllers\Api\Shop\CartController;
use App\Http\Controllers\Api\Shop\OrderController;

Route::prefix('products')->group(function () {
    Route::get('export/excel', [ProductExportController::class, 'excel'])
        ->middleware('permission:view products');

    Route::get('export/csv', [ProductExportController::class, 'csv'])
        ->middleware('permission:view products');

    Route::get('{product}/pdf', [ProductPdfController::class, 'show'])
        ->middleware('permission:view products');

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

Route::prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'index']);
    Route::post('{product}', [CartController::class, 'store']);
    Route::put('{product}', [CartController::class, 'update']);
    Route::delete('{product}', [CartController::class, 'destroy']);
    Route::delete('/', [CartController::class, 'empty']);
});

Route::prefix('orders')->group(function () {
    Route::post('checkout', [OrderController::class, 'checkout']);
    Route::get('/', [OrderController::class, 'index']);
    Route::get('{order}', [OrderController::class, 'show']);
    Route::get('{order}/sync-status', [OrderController::class, 'syncStatus']);
    Route::post('{order}/refund', [OrderController::class, 'refund']);
    Route::get('receipt/{orderNumber}', [OrderController::class, 'receipt']);
    Route::get('{order}/invoice', [OrderController::class, 'invoice']);
});


