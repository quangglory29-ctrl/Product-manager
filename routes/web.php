<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;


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

Route::get('/register', [RegisterController::class, 'create'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
Route::get('/confirm-email', [RegisterController::class, 'confirmEmail'])->name('confirm.email');
