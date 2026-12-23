<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::name('customer.')->group(function () {
    Route::livewire('/', 'customer::home')->name('home');
    Route::livewire('/products', 'customer::products')->name('products');
    Route::livewire('/orders', 'customer::orders')->name('orders');
    Route::livewire('/about', 'customer::about')->name('about');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::livewire('/', 'admin::dashboard')->name('dashboard');
        Route::livewire('/products', 'admin::products')->name('products');
        Route::livewire('/users', 'admin::users')->name('users');
        Route::livewire('/transactions', 'admin::transactions')->name('transactions');
    });

Route::prefix('kasir')
    ->name('cashier.')
    ->middleware(['auth', 'role:kasir,admin'])
    ->group(function () {
        Route::livewire('/', 'cashier::dashboard')->name('dashboard');
        Route::livewire('/history', 'cashier::history')->name('history');
        Route::livewire('/shift', 'cashier::shift')->name('shift');
    });

Route::middleware('guest')->group(function () {
    Route::livewire('/login', 'pages::login')->name('login');
    Route::livewire('/register', 'pages::register')->name('register');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');
