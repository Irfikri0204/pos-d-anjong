<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\ProductTransferController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleReturnController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\StockCardController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ------------------------------------------------------------ Master data
    // Hapus data master butuh permission tambahan "master-data.delete" (hanya Admin).

    Route::middleware('permission:categories.manage')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show', 'destroy']);
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('permission:master-data.delete')->name('categories.destroy');
    });

    Route::middleware('permission:units.manage')->group(function () {
        Route::resource('units', UnitController::class)->except(['show', 'destroy']);
        Route::delete('units/{unit}', [UnitController::class, 'destroy'])
            ->middleware('permission:master-data.delete')->name('units.destroy');
    });

    Route::middleware('permission:suppliers.manage')->group(function () {
        Route::resource('suppliers', SupplierController::class)->except(['show', 'destroy']);
        Route::delete('suppliers/{supplier}', [SupplierController::class, 'destroy'])
            ->middleware('permission:master-data.delete')->name('suppliers.destroy');
    });

    Route::middleware('permission:customers.manage')->group(function () {
        Route::resource('customers', CustomerController::class)->except(['destroy']);
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])
            ->middleware('permission:master-data.delete')->name('customers.destroy');
    });

    // Produk — route statis didaftarkan sebelum products/{product}.
    Route::prefix('products')->name('products.')->group(function () {
        Route::middleware('permission:products.manage')->group(function () {
            Route::get('codes', [ProductController::class, 'codes'])->name('codes');
            Route::get('import', [ProductTransferController::class, 'create'])->name('import.create');
            Route::post('import', [ProductTransferController::class, 'store'])->name('import.store');
            Route::get('import/template', [ProductTransferController::class, 'template'])->name('import.template');
            Route::get('labels', [ProductLabelController::class, 'create'])->name('labels.create');
            Route::post('labels', [ProductLabelController::class, 'print'])->name('labels.print');
            Route::get('create', [ProductController::class, 'create'])->name('create');
            Route::post('/', [ProductController::class, 'store'])->name('store');
            Route::get('{product}/edit', [ProductController::class, 'edit'])->name('edit');
            Route::put('{product}', [ProductController::class, 'update'])->name('update');
        });

        Route::middleware('permission:master-data.delete')->group(function () {
            Route::delete('{product}', [ProductController::class, 'destroy'])->name('destroy');
            Route::post('{id}/restore', [ProductController::class, 'restore'])->whereNumber('id')->name('restore');
        });

        Route::middleware('permission:products.view')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('index');
            Route::get('export', [ProductTransferController::class, 'export'])->name('export');
            Route::get('{product}', [ProductController::class, 'show'])->name('show');
        });
    });

    // ------------------------------------------------------------ Inventori

    Route::middleware('permission:purchases.manage')->group(function () {
        Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
    });

    Route::middleware('permission:stock-adjustments.manage')->prefix('stock-adjustments')->name('stock-adjustments.')->group(function () {
        Route::get('/', [StockAdjustmentController::class, 'index'])->name('index');
        Route::get('create', [StockAdjustmentController::class, 'create'])->name('create');
        Route::post('/', [StockAdjustmentController::class, 'store'])->name('store');
        Route::get('{number}', [StockAdjustmentController::class, 'show'])->where('number', 'ADJ-[0-9]{8}-[0-9]{4,}')->name('show');
    });

    // ------------------------------------------------------------ Shift & POS

    Route::middleware('permission:shifts.operate|shifts.view-all')->prefix('shifts')->name('shifts.')->group(function () {
        Route::get('/', [ShiftController::class, 'index'])->name('index');
        Route::get('create', [ShiftController::class, 'create'])->middleware('permission:shifts.operate')->name('create');
        Route::post('/', [ShiftController::class, 'store'])->middleware('permission:shifts.operate')->name('store');
        Route::get('{shift}', [ShiftController::class, 'show'])->name('show');
        Route::get('{shift}/close', [ShiftController::class, 'edit'])->name('edit');
        Route::put('{shift}/close', [ShiftController::class, 'update'])->name('update');
        Route::get('{shift}/report', [ShiftController::class, 'report'])->name('report');
    });

    Route::get('pos', PosController::class)->middleware('permission:pos.access')->name('pos.index');

    // ------------------------------------------------------------ Transaksi penjualan

    Route::get('sales/{sale}/receipt', [ReceiptController::class, 'show'])
        ->middleware('permission:sales.reprint')->name('sales.receipt');

    Route::middleware('permission:sales.view-own|sales.view-all')->group(function () {
        Route::get('sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });

    Route::post('sales/{sale}/void', [SaleController::class, 'void'])
        ->middleware('permission:sales.void')->name('sales.void');

    Route::middleware('permission:sales.return')->prefix('returns')->name('returns.')->group(function () {
        Route::get('/', [SaleReturnController::class, 'index'])->name('index');
        Route::get('create', [SaleReturnController::class, 'create'])->name('create');
        Route::post('/', [SaleReturnController::class, 'store'])->name('store');
        Route::get('{return}', [SaleReturnController::class, 'show'])->whereNumber('return')->name('show');
    });

    // ------------------------------------------------------------ Administrasi (Admin)

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('permission:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::put('users/{user}/password', [UserController::class, 'password'])->name('users.password');
        Route::post('users/{id}/restore', [UserController::class, 'restore'])->whereNumber('id')->name('users.restore');
    });

    Route::get('activity-logs', ActivityLogController::class)
        ->middleware('permission:activity-log.view')->name('activity-logs.index');

    // ------------------------------------------------------------ Laporan

    Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('{type}', [ReportController::class, 'show'])->name('show');
        Route::get('{type}/excel', [ReportController::class, 'excel'])->name('excel');
        Route::get('{type}/pdf', [ReportController::class, 'pdf'])->name('pdf');
    });

    Route::middleware('permission:stock-card.view')->prefix('stock-cards')->name('stock-cards.')->group(function () {
        Route::get('/', [StockCardController::class, 'index'])->name('index');
        Route::get('{product}', [StockCardController::class, 'show'])->whereNumber('product')->name('show');
    });
});

require __DIR__.'/auth.php';
