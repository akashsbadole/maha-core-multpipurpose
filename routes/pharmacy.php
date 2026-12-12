<?php

use App\Pharmacy\Http\Controllers\AlertController;
use App\Pharmacy\Http\Controllers\ProductController;
use App\Pharmacy\Http\Controllers\RefillController;
use App\Pharmacy\Http\Controllers\SaleController;
use App\Pharmacy\Http\Controllers\StockController;
use App\Pharmacy\Http\EnsurePharmacy;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsurePharmacy::class, 'permission:pharmacy.manage'])->prefix('pharmacy')->name('pharmacy.')->group(function () {
    Route::get('/sale', [SaleController::class, 'create'])->name('sale.create');
    Route::post('/sale', [SaleController::class, 'store'])->name('sale.store');
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/create', [StockController::class, 'create'])->name('stock.create');
    Route::post('/stock', [StockController::class, 'store'])->name('stock.store');
    Route::get('/stock/{batch}/edit', [StockController::class, 'edit'])->name('stock.edit');
    Route::put('/stock/{batch}', [StockController::class, 'update'])->name('stock.update');
    Route::delete('/stock/{batch}', [StockController::class, 'destroy'])->name('stock.destroy');

    Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');

    Route::get('/refills', [RefillController::class, 'index'])->name('refills.index');
    Route::post('/refills/{refill}/remind', [RefillController::class, 'remind'])->name('refills.remind');
    Route::post('/refills/{refill}/done', [RefillController::class, 'done'])->name('refills.done');
});
