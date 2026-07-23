<?php

use App\Http\Controllers\TatapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('tatap')->group(function () {
    Route::get('/', [TatapController::class, 'wallet'])->name('tatap.wallet');
    Route::get('/scan', [TatapController::class, 'scan'])->name('tatap.scan');
    Route::get('/top-up', [TatapController::class, 'topUp'])->name('tatap.topUp');
    Route::get('/history', [TatapController::class, 'history'])->name('tatap.history');
    Route::get('/profile', [TatapController::class, 'profile'])->name('tatap.profile');
});

Route::middleware(['auth', 'verified', 'admin'])->prefix('tatap/admin')->group(function () {
    Route::get('/cash-in', [TatapController::class, 'adminCashIn'])->name('tatap.admin.cashIn');
});
