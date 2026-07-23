<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('tatap')->group(function () {
    Route::get('/wallet/{tatapId}', [PaymentController::class, 'wallet']);
    Route::post('/pay', [PaymentController::class, 'pay']);
    Route::post('/verify-pin', [PaymentController::class, 'verifyPin']);
    Route::post('/top-up', [PaymentController::class, 'topUp']);
    Route::post('/cash-out', [PaymentController::class, 'cashOut']);
    Route::get('/transactions/{tatapId}', [PaymentController::class, 'transactions']);
});

Route::middleware(['auth', 'admin'])->prefix('admin/tatap')->group(function () {
    Route::get('/cash-ins', [AdminCashInController::class, 'list']);
    Route::post('/cash-ins/{id}/approve', [AdminCashInController::class, 'approve']);
    Route::post('/cash-ins/{id}/reject', [AdminCashInController::class, 'reject']);
});
