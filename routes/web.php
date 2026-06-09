<?php

use Illuminate\Support\Facades\Route;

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

        Route::view('/products', 'products')->name('products.index');
        Route::view('/products/{product}', 'products')->whereNumber('product');
        Route::view('/cart', 'products');
        Route::view('/checkout', 'products');
        Route::view('/orders', 'products');
        Route::view('/payment-result', 'products');
        Route::view('/receipt/{order}', 'products')->whereNumber('order');
        Route::view('/profile', 'products');
        Route::view('/users', 'products');
        Route::view('/role-permissions', 'products');
        
    });

Route::get('/login', function () {
    return view('products');
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return view('products');
})->name('password.reset');
