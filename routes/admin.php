<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CashInController;
use Illuminate\Support\Facades\Route;

// Admin auth (no middleware)
Route::prefix('06062001djc/ceo/admin')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login']);
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

// Admin protected pages
Route::middleware(['admin.auth'])->prefix('06062001djc/ceo/admin')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.users'))->name('admin.dashboard');
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
    Route::post('/users/{id}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('admin.users.toggleAdmin');
    Route::get('/cash-ins', [CashInController::class, 'index'])->name('admin.cashIn');
    Route::post('/cash-ins/{id}/approve', [CashInController::class, 'approve'])->name('admin.cashIn.approve');
    Route::post('/cash-ins/{id}/reject', [CashInController::class, 'reject'])->name('admin.cashIn.reject');
});
