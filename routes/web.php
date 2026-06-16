<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/vi/home');
});

Route::redirect('/products', '/vi/product-management');

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale'])
    ->group(function () {
        Route::view('/login', 'products')->name('login.localized');
        Route::view('/register', 'products');
        Route::view('/forgot-password', 'products');

<<<<<<< Updated upstream
        Route::view('/products', 'products')->name('products.index');
        Route::view('/profile', 'products');
        Route::view('/users', 'products');
        Route::view('/role-permissions', 'products');
=======
        Route::view('/home', 'products')->name('home.localized');
        Route::view('/product-management', 'products');
        Route::view('/product-management/{product}', 'products')->whereNumber('product');
        Route::get('/products', fn (string $locale) => redirect("/$locale/product-management"))->name('products.index');
        Route::get('/products/{product}', fn (string $locale, Product $product) => redirect("/$locale/product-management/{$product->id}"))->whereNumber('product');
        Route::view('/cart', 'products');
        Route::view('/checkout', 'products');
        Route::view('/orders', 'products');
        Route::view('/payment-result', 'products');
        Route::view('/receipt/{orderNumber}', 'products');        
        Route::view('/profile', 'products');
        Route::view('/users', 'products');
        Route::view('/role-permissions', 'products');
        Route::view('/user/{token}', 'products');
        Route::view('/friend-requests', 'products');
>>>>>>> Stashed changes
    });

Route::get('/login', function () {
    return view('products');
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return view('products');
})->name('password.reset');
