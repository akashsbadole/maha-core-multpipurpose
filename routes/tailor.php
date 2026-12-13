<?php

use App\Tailor\Http\Controllers\OrderController;
use App\Tailor\Http\Controllers\ProfileController;
use App\Tailor\Http\Controllers\WageController;
use App\Tailor\Http\Controllers\WorkerController;
use App\Tailor\Http\EnsureTailor;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureTailor::class, 'permission:tailor.manage'])->prefix('tailor')->name('tailor.')->group(function () {
    Route::get('/workers', [WorkerController::class, 'index'])->name('workers.index');
    Route::get('/workers/create', [WorkerController::class, 'create'])->name('workers.create');
    Route::post('/workers', [WorkerController::class, 'store'])->name('workers.store');
    Route::get('/workers/{worker}/edit', [WorkerController::class, 'edit'])->name('workers.edit');
    Route::put('/workers/{worker}', [WorkerController::class, 'update'])->name('workers.update');
    Route::delete('/workers/{worker}', [WorkerController::class, 'destroy'])->name('workers.destroy');

    Route::get('/fabrics', [\App\Tailor\Http\Controllers\FabricController::class, 'index'])->name('fabrics.index');
    Route::post('/fabrics', [\App\Tailor\Http\Controllers\FabricController::class, 'store'])->name('fabrics.store');
    Route::put('/fabrics/{fabric}', [\App\Tailor\Http\Controllers\FabricController::class, 'update'])->name('fabrics.update');
    Route::delete('/fabrics/{fabric}', [\App\Tailor\Http\Controllers\FabricController::class, 'destroy'])->name('fabrics.destroy');

    Route::get('/profiles', [ProfileController::class, 'index'])->name('profiles.index');
    Route::get('/profiles/create', [ProfileController::class, 'create'])->name('profiles.create');
    Route::post('/profiles', [ProfileController::class, 'store'])->name('profiles.store');

    Route::get('/wages', [WageController::class, 'index'])->name('wages.index');
    Route::post('/wages/payout', [WageController::class, 'payout'])->name('wages.payout');
    Route::post('/wages/capacity', [WageController::class, 'capacity'])->name('wages.capacity');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    Route::post('/orders/{order}/advance', [OrderController::class, 'advance'])->name('orders.advance');
    Route::post('/orders/{order}/status', [OrderController::class, 'status'])->name('orders.status');
    Route::post('/orders/{order}/items/{item}/complete', [OrderController::class, 'completeItem'])->name('orders.items.complete');
    Route::post('/orders/{order}/deliver', [OrderController::class, 'deliver'])->name('orders.deliver');
});
