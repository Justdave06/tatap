<?php

use App\Http\Controllers\ForgotPinController;
use App\Http\Controllers\PinLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('tatap.wallet')
        : redirect()->route('login');
})->name('home');

Route::middleware(['guest'])->group(function () {
    Route::get('/forgot-pin', [ForgotPinController::class, 'showLinkRequestForm'])->name('forgot.pin.form');
    Route::post('/forgot-pin', [ForgotPinController::class, 'sendOtp'])->name('forgot.pin.send');
    Route::get('/reset-pin/{token}', [ForgotPinController::class, 'showResetForm'])->name('forgot.pin.reset');
    Route::post('/reset-pin', [ForgotPinController::class, 'reset'])->name('forgot.pin.update');
    Route::post('/tatap/login', [PinLoginController::class, 'login']);
    Route::post('/tatap/check-mobile', [PinLoginController::class, 'checkMobile']);
    Route::get('/tatap/device-user', [PinLoginController::class, 'user']);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/tatap.php';
require __DIR__.'/admin.php';
