<?php

use App\Photographer\Http\Controllers\BookingController;
use App\Photographer\Http\Controllers\CrewController;
use App\Photographer\Http\Controllers\PackageController;
use App\Photographer\Http\EnsurePhotographer;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsurePhotographer::class, 'permission:photographer.manage'])->prefix('photographer')->name('photographer.')->group(function () {
    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
    Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

    Route::get('/gear', [\App\Photographer\Http\Controllers\GearController::class, 'index'])->name('gear.index');
    Route::post('/gear', [\App\Photographer\Http\Controllers\GearController::class, 'store'])->name('gear.store');
    Route::put('/gear/{gear}', [\App\Photographer\Http\Controllers\GearController::class, 'update'])->name('gear.update');
    Route::delete('/gear/{gear}', [\App\Photographer\Http\Controllers\GearController::class, 'destroy'])->name('gear.destroy');
    Route::get('/crew', [CrewController::class, 'index'])->name('crew.index');
    Route::get('/crew/create', [CrewController::class, 'create'])->name('crew.create');
    Route::post('/crew', [CrewController::class, 'store'])->name('crew.store');
    Route::get('/crew/{crew}/edit', [CrewController::class, 'edit'])->name('crew.edit');
    Route::put('/crew/{crew}', [CrewController::class, 'update'])->name('crew.update');
    Route::delete('/crew/{crew}', [CrewController::class, 'destroy'])->name('crew.destroy');

    Route::get('/balances', [BookingController::class, 'balances'])->name('balances.index');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');

    Route::post('/bookings/{booking}/advance', [BookingController::class, 'recordAdvance'])->name('bookings.advance');
    Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
    Route::post('/bookings/{booking}/deliver', [BookingController::class, 'deliver'])->name('bookings.deliver');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/gallery', [BookingController::class, 'updateGallery'])->name('bookings.gallery');

    Route::post('/bookings/{booking}/quotes', [BookingController::class, 'storeQuote'])->name('bookings.quotes.store');
    Route::post('/bookings/{booking}/quotes/{quote}/send', [BookingController::class, 'sendQuote'])->name('bookings.quotes.send');
    Route::post('/bookings/{booking}/quotes/{quote}/accept', [BookingController::class, 'acceptQuote'])->name('bookings.quotes.accept');

    Route::post('/bookings/{booking}/assignments', [BookingController::class, 'storeAssignment'])->name('bookings.assignments.store');

    Route::post('/bookings/{booking}/deliverables/{deliverable}/due', [BookingController::class, 'updateDeliverable'])->name('bookings.deliverables.due');
    Route::post('/bookings/{booking}/deliverables/{deliverable}/advance', [BookingController::class, 'advanceDeliverable'])->name('bookings.deliverables.advance');

    Route::post('/bookings/{booking}/expenses', [BookingController::class, 'storeExpense'])->name('bookings.expenses.store');
});
