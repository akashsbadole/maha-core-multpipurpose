<?php

use App\Society\Http\Controllers\BillingController;
use App\Society\Http\Controllers\ChargeHeadController;
use App\Society\Http\Controllers\ComplaintController;
use App\Society\Http\Controllers\FlatController;
use App\Society\Http\Controllers\NoticeController;
use App\Society\Http\EnsureSociety;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureSociety::class, 'permission:society.manage'])->prefix('society')->name('society.')->group(function () {
    Route::get('/flats', [FlatController::class, 'index'])->name('flats.index');
    Route::get('/flats/create', [FlatController::class, 'create'])->name('flats.create');
    Route::post('/flats', [FlatController::class, 'store'])->name('flats.store');
    Route::get('/flats/import', [FlatController::class, 'importForm'])->name('flats.import');
    Route::post('/flats/import', [FlatController::class, 'import'])->name('flats.import.store');
    Route::get('/flats/{flat}', [FlatController::class, 'show'])->name('flats.show');
    Route::get('/flats/{flat}/edit', [FlatController::class, 'edit'])->name('flats.edit');
    Route::put('/flats/{flat}', [FlatController::class, 'update'])->name('flats.update');
    Route::delete('/flats/{flat}', [FlatController::class, 'destroy'])->name('flats.destroy');

    Route::get('/charges', [ChargeHeadController::class, 'index'])->name('charges.index');
    Route::post('/charges', [ChargeHeadController::class, 'store'])->name('charges.store');
    Route::get('/charges/{head}/edit', [ChargeHeadController::class, 'edit'])->name('charges.edit');
    Route::put('/charges/{head}', [ChargeHeadController::class, 'update'])->name('charges.update');
    Route::post('/charges/{head}/toggle', [ChargeHeadController::class, 'toggle'])->name('charges.toggle');
    Route::delete('/charges/{head}', [ChargeHeadController::class, 'destroy'])->name('charges.destroy');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing', [BillingController::class, 'store'])->name('billing.store');

    Route::get('/complaints', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/complaints/create', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/complaints', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::get('/complaints/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::get('/complaints/{complaint}/edit', [ComplaintController::class, 'edit'])->name('complaints.edit');
    Route::put('/complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update');
    Route::delete('/complaints/{complaint}', [ComplaintController::class, 'destroy'])->name('complaints.destroy');
    Route::post('/complaints/{complaint}/status', [ComplaintController::class, 'updateStatus'])->name('complaints.status');

    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::get('/notices/create', [NoticeController::class, 'create'])->name('notices.create');
    Route::post('/notices', [NoticeController::class, 'store'])->name('notices.store');
    Route::get('/notices/{notice}', [NoticeController::class, 'show'])->name('notices.show');
    Route::get('/notices/{notice}/edit', [NoticeController::class, 'edit'])->name('notices.edit');
    Route::put('/notices/{notice}', [NoticeController::class, 'update'])->name('notices.update');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
});
