<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CardOrderController;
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
    Route::get('/', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/counts', [AdminDashboardController::class, 'counts'])->name('admin.counts');
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
    Route::post('/users/{id}/toggle-admin', [AdminUserController::class, 'toggleAdmin'])->name('admin.users.toggleAdmin');
    Route::post('/users/{id}/block', [AdminUserController::class, 'block'])->name('admin.users.block');
    Route::post('/users/{id}/unblock', [AdminUserController::class, 'unblock'])->name('admin.users.unblock');
    Route::post('/users/{id}/hold', [AdminUserController::class, 'hold'])->name('admin.users.hold');
    Route::post('/users/{id}/release', [AdminUserController::class, 'release'])->name('admin.users.release');
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    Route::get('/cash-ins', [CashInController::class, 'index'])->name('admin.cashIn');
    Route::post('/cash-ins/{id}/approve', [CashInController::class, 'approve'])->name('admin.cashIn.approve');
    Route::post('/cash-ins/{id}/reject', [CashInController::class, 'reject'])->name('admin.cashIn.reject');
    Route::get('/card-orders', [CardOrderController::class, 'index'])->name('admin.cardOrders');
    Route::post('/card-orders/{id}/approve', [CardOrderController::class, 'approve'])->name('admin.cardOrders.approve');
    Route::post('/card-orders/{id}/reject', [CardOrderController::class, 'reject'])->name('admin.cardOrders.reject');
    Route::post('/card-orders/{id}/status', [CardOrderController::class, 'updateStatus'])->name('admin.cardOrders.updateStatus');
    Route::get('/cards', [CardOrderController::class, 'cards'])->name('admin.cards');
    Route::post('/cards/{id}/block', [CardOrderController::class, 'blockCard'])->name('admin.cards.block');
    Route::post('/cards/{id}/disable', [CardOrderController::class, 'disableCard'])->name('admin.cards.disable');
    Route::post('/cards/{id}/activate', [CardOrderController::class, 'activateCard'])->name('admin.cards.activate');
    Route::post('/cards/{id}/approve-disable', [CardOrderController::class, 'approveDisable'])->name('admin.cards.approveDisable');
    Route::post('/cards/{id}/reject-disable', [CardOrderController::class, 'rejectDisable'])->name('admin.cards.rejectDisable');
    Route::post('/generate-report', [AdminDashboardController::class, 'generateReport'])->name('admin.generateReport');
    Route::get('/reports', [AdminDashboardController::class, 'reports'])->name('admin.reports');
    Route::get('/reports/{period}/print', [AdminDashboardController::class, 'printReport'])->name('admin.reports.print');
});
