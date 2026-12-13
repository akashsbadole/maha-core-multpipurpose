<?php

use App\Transport\Http\Controllers\DriverController;
use App\Transport\Http\Controllers\LrController;
use App\Transport\Http\Controllers\PageController;
use App\Transport\Http\Controllers\TripController;
use App\Transport\Http\Controllers\VehicleController;
use App\Transport\Http\EnsureTransport;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureTransport::class, 'permission:transport.manage'])->prefix('transport')->name('transport.')->group(function () {
    Route::get('/', [PageController::class, 'board'])->name('board');
    Route::get('/pending', [PageController::class, 'pending'])->name('pending.index');
    Route::get('/alerts', [PageController::class, 'alerts'])->name('alerts.index');
    Route::get('/bill', [PageController::class, 'billForm'])->name('bill.form');
    Route::post('/bill', [PageController::class, 'bill'])->name('bill.store');

    Route::get('/vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::put('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('/vehicles/{vehicle}', [VehicleController::class, 'destroy'])->name('vehicles.destroy');

    Route::get('/drivers', [DriverController::class, 'index'])->name('drivers.index');
    Route::get('/drivers/create', [DriverController::class, 'create'])->name('drivers.create');
    Route::post('/drivers', [DriverController::class, 'store'])->name('drivers.store');
    Route::get('/drivers/{driver}/edit', [DriverController::class, 'edit'])->name('drivers.edit');
    Route::put('/drivers/{driver}', [DriverController::class, 'update'])->name('drivers.update');
    Route::delete('/drivers/{driver}', [DriverController::class, 'destroy'])->name('drivers.destroy');

    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('/trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::get('/trips/{trip}/edit', [TripController::class, 'edit'])->name('trips.edit');
    Route::put('/trips/{trip}', [TripController::class, 'update'])->name('trips.update');
    Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->name('trips.destroy');
    Route::post('/trips/{trip}/expenses', [TripController::class, 'storeExpense'])->name('trips.expenses.store');
    Route::post('/trips/{trip}/advance', [TripController::class, 'storeAdvance'])->name('trips.advance.store');

    Route::get('/lrs', [LrController::class, 'index'])->name('lrs.index');
    Route::get('/lrs/create', [LrController::class, 'create'])->name('lrs.create');
    Route::post('/lrs', [LrController::class, 'store'])->name('lrs.store');
    Route::get('/lrs/{lr}', [LrController::class, 'show'])->name('lrs.show');
    Route::post('/lrs/{lr}/deliver', [LrController::class, 'deliver'])->name('lrs.deliver');
    Route::post('/lrs/{lr}/pod', [LrController::class, 'pod'])->name('lrs.pod');
    Route::get('/lrs/{lr}/pod', [LrController::class, 'podDownload'])->name('lrs.pod.download');

    Route::get('/maintenance', [\App\Transport\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/maintenance', [\App\Transport\Http\Controllers\MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::delete('/maintenance/{maintenance}', [\App\Transport\Http\Controllers\MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
    Route::get('/lrs/{lr}/pdf', [LrController::class, 'pdf'])->name('lrs.pdf');
});
