<?php

use App\Http\Controllers\Auth\GuestLoginController;
use Illuminate\Support\Facades\Route;

Route::post('guest-login', GuestLoginController::class)
    ->middleware(['guest', 'throttle:10,1'])
    ->name('guest-login');

Route::middleware('auth')->group(function () {
    Route::livewire('/', 'pages::home')->name('home');
    Route::livewire('record', 'pages::record')->name('record');

    // 第2・第3段階で作る画面
    Route::view('statistics', 'coming-soon', ['title' => '統計'])->name('statistics');
    Route::view('fields', 'coming-soon', ['title' => 'フィールド'])->name('fields');

    Route::view('settings', 'settings')->name('settings');
});
