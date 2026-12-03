<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\ValuationController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::middleware('can:manage-items')->group(function () {
        Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
        Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    });
    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');

    Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');
    Route::get('/movements/export', [MovementController::class, 'export'])->name('movements.export');

    Route::get('/receipts/create', [ReceiptController::class, 'create'])->name('receipts.create');
    Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::get('/issues/create', [IssueController::class, 'create'])->name('issues.create');
    Route::post('/issues', [IssueController::class, 'store'])->name('issues.store');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/counts/create', [StockCountController::class, 'create'])->name('counts.create');
    Route::post('/counts', [StockCountController::class, 'store'])->name('counts.store');

    Route::get('/valuation', [ValuationController::class, 'index'])->name('valuation.index');
    Route::get('/valuation/export', [ValuationController::class, 'export'])->name('valuation.export');
});
