<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashCategoryController;
use App\Http\Controllers\CashTransactionController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');

    // Produk & kategori: semua peran boleh melihat, hanya Gudang yang mengelola.
    Route::get('/products', [ProductController::class, 'index'])->middleware('can:view-products')->name('products.index');
    Route::get('/categories', [CategoryController::class, 'index'])->middleware('can:view-products')->name('categories.index');
    Route::middleware('can:manage-products')->group(function () {
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::resource('categories', CategoryController::class)->except(['index', 'show']);
    });

    // Stok
    Route::middleware('can:view-stock')->group(function () {
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stock/history', [StockController::class, 'history'])->name('stock.history');
    });
    Route::middleware('can:manage-stock')->group(function () {
        Route::get('/stock/{product}/restock', [StockController::class, 'restockForm'])->name('stock.restock');
        Route::post('/stock/{product}/restock', [StockController::class, 'restock'])->name('stock.restock.store');
        Route::get('/stock/{product}/adjust', [StockController::class, 'adjustForm'])->name('stock.adjust');
        Route::post('/stock/{product}/adjust', [StockController::class, 'adjust'])->name('stock.adjust.store');
    });

    // Penjualan
    Route::middleware('can:manage-sales')->group(function () {
        Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::patch('/sales/{sale}/status', [SaleController::class, 'updateStatus'])->name('sales.status');
    });
    Route::middleware('can:view-sales')->group(function () {
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });

    // Buku kas
    Route::middleware('can:manage-cash')->group(function () {
        Route::resource('cash', CashTransactionController::class)->except(['index', 'show'])->parameters(['cash' => 'cash']);
        Route::resource('cash-categories', CashCategoryController::class)->except(['show']);
    });
    Route::get('/cash', [CashTransactionController::class, 'index'])->middleware('can:view-cash')->name('cash.index');

    // Analitik
    Route::middleware('can:view-analytics')->group(function () {
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
    });

    // Laporan
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::middleware('can:report-stock')->group(function () {
            Route::get('/stock', [ReportController::class, 'stock'])->name('stock');
            Route::get('/stock/export', [ReportController::class, 'stockExport'])->name('stock.export');
        });
        Route::middleware('can:report-sales')->group(function () {
            Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
            Route::get('/sales/export', [ReportController::class, 'salesExport'])->name('sales.export');
        });
        Route::middleware('can:report-financial')->group(function () {
            Route::get('/financial', [ReportController::class, 'financial'])->name('financial');
            Route::get('/financial/export', [ReportController::class, 'financialExport'])->name('financial.export');
        });
    });

    // Admin
    Route::middleware('can:manage-users')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
    });
    Route::middleware('can:manage-settings')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::get('/settings/form', [SettingController::class, 'editForm'])->name('settings.form');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/start', [SettingController::class, 'start'])->name('settings.start');
        Route::post('/settings/lock', [SettingController::class, 'toggleLock'])->name('settings.lock');
    });
});

Route::get('/setup-migrate-db', function () {
    Artisan::call('migrate', ['--force' => true]);
    return 'Migrasi selesai: ' . Artisan::output();
});