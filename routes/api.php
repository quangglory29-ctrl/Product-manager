<?php

use App\Http\Controllers\Api\V1\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});
Route::prefix('v1/{locale}')
    ->middleware('setLocale')
    ->group(function () {
        Route::apiResource('products', ProductController::class);
    });
