<?php

use App\Http\Controllers\Auth\GuestLoginController;
use Illuminate\Support\Facades\Route;

Route::post('guest-login', GuestLoginController::class)
    ->middleware(['guest', 'throttle:10,1'])
    ->name('guest-login');

// 登録する前にも読めるように、ログインしていなくても開ける
Route::view('terms', 'terms')->name('terms');

Route::middleware('auth')->group(function () {
    Route::livewire('/', 'pages::home')->name('home');
    Route::livewire('record', 'pages::record')->name('record');

    Route::livewire('statistics', 'pages::statistics')->name('statistics');
    Route::livewire('battle-days/{battleDay}', 'pages::battle-day')->whereNumber('battleDay')->name('battle-days.show');

    Route::livewire('fields', 'pages::fields')->name('fields');
    Route::livewire('fields/{field}', 'pages::field')->whereNumber('field')->name('fields.show');

    Route::view('settings', 'settings')->name('settings');

    // ゲストは開けない（保存の処理の中でも、もう一度確かめる）
    Route::middleware('can:write')->group(function () {
        Route::livewire('settings/account', 'pages::settings.account')->name('settings.account');
        Route::livewire('settings/password', 'pages::settings.password')->name('settings.password');
        Route::livewire('settings/contact', 'pages::settings.contact')->name('settings.contact');
    });
});
