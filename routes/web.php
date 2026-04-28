<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/vi/products');
});

Route::redirect('/products', '/vi/products');

Route::prefix('{locale}')
    ->where(['locale' => 'en|vi'])
    ->middleware('setLocale')
    ->group(function () {
        Route::view('/products', 'products')->name('products.index');
    });
