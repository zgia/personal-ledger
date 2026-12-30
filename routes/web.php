<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/ledgers', [LedgerController::class, 'index'])->name('ledgers.index');
    Route::post('/ledgers', [LedgerController::class, 'store'])->name('ledgers.store');
    Route::post('/ledgers/{ledger}/switch', [LedgerController::class, 'switch'])->name('ledgers.switch');
    Route::patch('/ledgers/{ledger}', [LedgerController::class, 'update'])->name('ledgers.update');
    Route::get('/ledgers/{ledger}', [LedgerController::class, 'show'])->name('ledgers.show');
    Route::post('/ledgers/{ledger}/members', [LedgerController::class, 'storeMember'])->name('ledgers.members.store');
    Route::delete('/ledgers/{ledger}/members/{memberUser}', [LedgerController::class, 'destroyMember'])->name('ledgers.members.destroy');

    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transactions/suggestions', [TransactionController::class, 'suggestions'])->name('transactions.suggestions');
    Route::resource('transactions', TransactionController::class);

    Route::get('/statistics', [StatisticsController::class, 'index'])->name('statistics.index');

    Route::post('/categories/merge', [CategoryController::class, 'merge'])->name('categories.merge');
    Route::post('/categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::post('/categories/{category}/toggle', [CategoryController::class, 'toggle'])->name('categories.toggle');
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
});
