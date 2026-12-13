<?php

use App\Dairy\Http\Controllers\CollectionController;
use App\Dairy\Http\Controllers\CycleController;
use App\Dairy\Http\Controllers\FarmerController;
use App\Dairy\Http\Controllers\PassbookController;
use App\Dairy\Http\Controllers\ProduceController;
use App\Dairy\Http\Controllers\RateChartController;
use App\Dairy\Http\EnsureDairy;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureDairy::class, 'permission:dairy.manage'])->prefix('dairy')->name('dairy.')->group(function () {
    Route::get('/', [CollectionController::class, 'index'])->name('collections.index');
    Route::post('/collections', [CollectionController::class, 'store'])->name('collections.store');

    Route::get('/farmers', [FarmerController::class, 'index'])->name('farmers.index');
    Route::get('/farmers/create', [FarmerController::class, 'create'])->name('farmers.create');
    Route::post('/farmers', [FarmerController::class, 'store'])->name('farmers.store');
    Route::delete('/farmers/{farmer}', [FarmerController::class, 'destroy'])->name('farmers.destroy');

    Route::get('/rates', [RateChartController::class, 'index'])->name('rates.index');
    Route::post('/rates', [RateChartController::class, 'store'])->name('rates.store');
    Route::delete('/rates/{chart}', [RateChartController::class, 'destroy'])->name('rates.destroy');

    Route::get('/cycles', [CycleController::class, 'index'])->name('cycles.index');
    Route::post('/cycles', [CycleController::class, 'store'])->name('cycles.store');
    Route::post('/cycles/{cycle}/pay', [CycleController::class, 'pay'])->name('cycles.pay');
    Route::post('/advance', [CycleController::class, 'advance'])->name('advance');

    Route::get('/passbook', [PassbookController::class, 'index'])->name('passbook.index');
    Route::get('/farmers/{farmer}/passbook.pdf', [PassbookController::class, 'pdf'])->name('passbook.pdf');

    Route::get('/shares', [\App\Dairy\Http\Controllers\ShareController::class, 'index'])->name('shares.index');
    Route::post('/shares', [\App\Dairy\Http\Controllers\ShareController::class, 'store'])->name('shares.store');
    Route::get('/bank-export.csv', [\App\Dairy\Http\Controllers\ShareController::class, 'bankExport'])->name('bank-export');

    Route::get('/produce', [ProduceController::class, 'index'])->name('produce.index');
    Route::post('/produce/commodities', [ProduceController::class, 'commodity'])->name('produce.commodities.store');
    Route::post('/produce/rates', [ProduceController::class, 'rate'])->name('produce.rates.store');
    Route::post('/produce/slips', [ProduceController::class, 'slip'])->name('produce.slips.store');
    Route::post('/produce/invoice-buyer', [ProduceController::class, 'invoiceBuyer'])->name('produce.invoice-buyer');
    Route::get('/produce/commodities/{commodity}/history', [ProduceController::class, 'history'])->name('produce.history');
});
