<?php

use App\Retail\Http\Controllers\BillController;
use App\Retail\Http\Controllers\CollectionController;
use App\Retail\Http\Controllers\ItemController;
use App\Retail\Http\EnsureRetail;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureRetail::class, 'permission:retail.manage'])->prefix('retail')->name('retail.')->group(function () {
    Route::get('/bills', [BillController::class, 'index'])->name('bills.index');
    Route::get('/bill', [BillController::class, 'create'])->name('bill.create');
    Route::post('/bill', [BillController::class, 'store'])->name('bill.store');

    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
    Route::post('/items', [ItemController::class, 'store'])->name('items.store');
    Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
    Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
    Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');

    Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
    Route::post('/collections/{party}/promise', [CollectionController::class, 'promise'])->name('collections.promise');
    Route::post('/promises/{promise}/fulfil', [CollectionController::class, 'fulfil'])->name('collections.fulfil');
    Route::post('/promises/{promise}/cancel', [CollectionController::class, 'cancel'])->name('collections.cancel');
    Route::delete('/promises/{promise}', [CollectionController::class, 'destroy'])->name('collections.promise.destroy');
});
