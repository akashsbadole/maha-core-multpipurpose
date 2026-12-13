<?php

use App\Agri\Http\Controllers\FarmerController;
use App\Agri\Http\Controllers\ProductController;
use App\Agri\Http\Controllers\SaleController;
use App\Agri\Http\Controllers\SeasonController;
use App\Agri\Http\EnsureAgri;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureAgri::class, 'permission:agri.manage'])->prefix('agri')->name('agri.')->group(function () {
    Route::get('/', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/seasons', [SeasonController::class, 'index'])->name('seasons.index');
    Route::post('/seasons', [SeasonController::class, 'store'])->name('seasons.store');
    Route::delete('/seasons/{season}', [SeasonController::class, 'destroy'])->name('seasons.destroy');
    Route::get('/seasons/{season}/summary', [SaleController::class, 'summary'])->name('seasons.summary');

    Route::get('/farmers', [FarmerController::class, 'index'])->name('farmers.index');
    Route::get('/farmers/create', [FarmerController::class, 'create'])->name('farmers.create');
    Route::post('/farmers', [FarmerController::class, 'store'])->name('farmers.store');
    Route::get('/farmers/{profile}/edit', [FarmerController::class, 'edit'])->name('farmers.edit');
    Route::put('/farmers/{profile}', [FarmerController::class, 'update'])->name('farmers.update');
    Route::delete('/farmers/{profile}', [FarmerController::class, 'destroy'])->name('farmers.destroy');

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::post('/products/purchase', [ProductController::class, 'purchase'])->name('products.purchase');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{invoice}', [SaleController::class, 'show'])->name('sales.show');
    Route::post('/sales/{invoice}/collect', [SaleController::class, 'collect'])->name('sales.collect');
    Route::post('/sales/{invoice}/promise', [SaleController::class, 'promise'])->name('sales.promise');
    Route::post('/sales/{invoice}/write-off', [SaleController::class, 'writeOff'])->name('sales.write-off');
    Route::get('/village', [SaleController::class, 'village'])->name('village');

    Route::get('/targets', [\App\Agri\Http\Controllers\TargetController::class, 'index'])->name('targets.index');
    Route::post('/targets', [\App\Agri\Http\Controllers\TargetController::class, 'store'])->name('targets.store');
    Route::delete('/targets/{target}', [\App\Agri\Http\Controllers\TargetController::class, 'destroy'])->name('targets.destroy');

    Route::get('/advisories', [\App\Agri\Http\Controllers\AdvisoryController::class, 'index'])->name('advisories.index');
    Route::post('/advisories', [\App\Agri\Http\Controllers\AdvisoryController::class, 'store'])->name('advisories.store');
    Route::get('/advisories/{advisory}', [\App\Agri\Http\Controllers\AdvisoryController::class, 'show'])->name('advisories.show');
    Route::delete('/advisories/{advisory}', [\App\Agri\Http\Controllers\AdvisoryController::class, 'destroy'])->name('advisories.destroy');
});
