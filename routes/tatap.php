<?php

use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TatapController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('tatap')->group(function () {
    Route::get('/', [TatapController::class, 'wallet'])->name('tatap.wallet');
    Route::get('/scan', [TatapController::class, 'scan'])->name('tatap.scan');
    Route::get('/top-up', [TatapController::class, 'topUp'])->name('tatap.topUp');
    Route::get('/history', [TatapController::class, 'history'])->name('tatap.history');
    Route::get('/profile', [TatapController::class, 'profile'])->name('tatap.profile');
    Route::get('/order-card', [TatapController::class, 'orderCard'])->name('tatap.orderCard');
    Route::post('/order-card', [PaymentController::class, 'orderCard'])->name('tatap.orderCard.submit');
    Route::get('/my-orders', [TatapController::class, 'myOrders'])->name('tatap.myOrders');
    Route::get('/cards', [TatapController::class, 'cards'])->name('tatap.cards');
    Route::post('/cards/block', [TatapController::class, 'blockCard'])->name('tatap.cards.block');
    Route::post('/cards/disable', [TatapController::class, 'disableCard'])->name('tatap.cards.disable');
    Route::post('/cards/activate', [TatapController::class, 'activateCard'])->name('tatap.cards.activate');
});

