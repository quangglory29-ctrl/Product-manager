<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;

Route::get('/', function () {
    return redirect('/vi/products');
});

Route::redirect('/products', '/vi/products');

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale'])
    ->group(function () {
        Route::view('/login', 'products')->name('login.localized');
        Route::view('/register', 'products');
        Route::view('/forgot-password', 'products');

        Route::middleware('auth')->group(function () {
            Route::view('/products', 'products')->name('products.index');
            Route::view('/profile', 'products');
            Route::view('/users', 'products')->middleware('can:viewAny,' . User::class);
            Route::view('/role-permissions', 'products')->middleware('role:Super Admin');
        });
    });

Route::get('/login', function () {
    return view('products');
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return view('products');
})->name('password.reset');
