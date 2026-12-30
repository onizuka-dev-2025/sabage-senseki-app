<?php

use App\Http\Controllers\Auth\GuestLoginController;
use Illuminate\Support\Facades\Route;

Route::post('guest-login', GuestLoginController::class)
    ->middleware(['guest', 'throttle:10,1'])
    ->name('guest-login');

Route::middleware('auth')->group(function () {
    Route::livewire('/', 'pages::home')->name('home');
    Route::livewire('record', 'pages::record')->name('record');

    Route::livewire('statistics', 'pages::statistics')->name('statistics');
    Route::livewire('battle-days/{battleDay}', 'pages::battle-day')->whereNumber('battleDay')->name('battle-days.show');

    // 第3段階で作る画面
    Route::view('fields', 'coming-soon', ['title' => 'フィールド'])->name('fields');

    Route::view('settings', 'settings')->name('settings');
});
