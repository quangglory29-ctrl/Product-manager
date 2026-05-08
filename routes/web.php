<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;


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

Route::get('/login', function () {
    return response()->json([
        'message' => 'Please login first.',
    ], 401);
})->name('login');
