<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/vi/products');
});

Route::redirect('/products', '/vi/products');

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware(['setLocale', 'auth'])
    ->group(function () {
        Route::view('/products', 'products')->name('products.index');
        Route::view('/profile', 'products');
        Route::view('/users', 'products')->middleware('role:Admin');
        Route::view('/role-permissions', 'products')->middleware('role:Admin');
    });

Route::get('/login', function () {
    return view('products');
})->name('login');

Route::get('/reset-password/{token}', function (string $token) {
    return view('products');
})->name('password.reset');
