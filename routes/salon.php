<?php

use App\Salon\Http\Controllers\BoardController;
use App\Salon\Http\Controllers\CommissionController;
use App\Salon\Http\Controllers\CustomerController;
use App\Salon\Http\Controllers\JobCardController;
use App\Salon\Http\Controllers\PackageController;
use App\Salon\Http\Controllers\ServiceController;
use App\Salon\Http\Controllers\StaffController;
use App\Salon\Http\EnsureSalon;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureSalon::class, 'permission:salon.manage'])->prefix('salon')->name('salon.')->group(function () {
    Route::get('/', [BoardController::class, 'index'])->name('board');
    Route::post('/book', [BoardController::class, 'book'])->name('appointments.book');
    Route::post('/appointments/{appointment}/status', [BoardController::class, 'status'])->name('appointments.status');
    Route::post('/appointments/{appointment}/complete', [BoardController::class, 'complete'])->name('appointments.complete');
    Route::post('/appointments/{appointment}/redeem', [BoardController::class, 'redeem'])->name('appointments.redeem');
    Route::post('/appointments/{appointment}/products', [BoardController::class, 'addProduct'])->name('appointments.products.store');
    Route::get('/products', [\App\Salon\Http\Controllers\ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [\App\Salon\Http\Controllers\ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [\App\Salon\Http\Controllers\ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [\App\Salon\Http\Controllers\ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{party}', [CustomerController::class, 'show'])->name('customers.show');
    Route::post('/customers/{party}/notes', [CustomerController::class, 'note'])->name('customers.notes.store');

    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');

    Route::get('/commission', [CommissionController::class, 'index'])->name('commission.index');
    Route::post('/commission/payout', [CommissionController::class, 'payout'])->name('commission.payout');
    Route::post('/commission/settings', [CommissionController::class, 'settings'])->name('commission.settings');

    Route::get('/jobcards', [JobCardController::class, 'index'])->name('jobcards.index');
    Route::post('/jobcards', [JobCardController::class, 'store'])->name('jobcards.store');
    Route::post('/jobcards/{jobCard}/approve', [JobCardController::class, 'approve'])->name('jobcards.approve');
    Route::post('/jobcards/{jobCard}/ready', [JobCardController::class, 'ready'])->name('jobcards.ready');
    Route::post('/jobcards/{jobCard}/deliver', [JobCardController::class, 'deliver'])->name('jobcards.deliver');
});
