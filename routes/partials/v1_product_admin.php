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
use App\Http\Controllers\Api\Social\PostController;
use App\Http\Controllers\Api\Social\PublicUserController;
use App\Http\Controllers\Api\Social\FriendController;
use App\Http\Controllers\Api\Social\ChatController;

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

Route::prefix('posts')->group(function () {
    Route::get('/', [PostController::class, 'index']);
    Route::post('/', [PostController::class, 'store']);
});

Route::prefix('users/token/{token}')->group(function () {
    Route::get('/', [PublicUserController::class, 'show']);
    Route::get('posts', [PublicUserController::class, 'posts']);
    Route::get('friends', [PublicUserController::class, 'friends']);
});

Route::prefix('friends')->group(function () {
    Route::get('/', [FriendController::class, 'friends']);
    Route::post('{token}', [FriendController::class, 'send']);
    Route::delete('{token}', [FriendController::class, 'unfriend']);
});

Route::prefix('friend-requests')->group(function () {
    Route::get('incoming', [FriendController::class, 'incoming']);
    Route::post('{friendRequest}/cancel', [FriendController::class, 'cancel']);
    Route::post('{friendRequest}/accept', [FriendController::class, 'accept']);
    Route::post('{friendRequest}/reject', [FriendController::class, 'reject']);
});

Route::prefix('chat')->group(function () {
    Route::get('friends', [ChatController::class, 'friends']);
    Route::get('unread', [ChatController::class, 'unread']);
});

Route::prefix('conversations')->group(function () {
    Route::get('{friendToken}', [ChatController::class, 'conversation']);
    Route::get('{conversation}/messages', [ChatController::class, 'messages']);
    Route::post('{friendToken}/messages', [ChatController::class, 'send']);
});
