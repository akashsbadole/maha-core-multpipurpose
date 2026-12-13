<?php

use App\Events\Http\Controllers\AuspiciousDateController;
use App\Events\Http\Controllers\BookingController;
use App\Events\Http\Controllers\BookingFeatureController;
use App\Events\Http\Controllers\PackageController;
use App\Events\Http\Controllers\ResourceController;
use App\Events\Http\EnsureEvents;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureEvents::class, 'permission:events.manage'])->prefix('events')->name('events.')->group(function () {
    Route::get('/', [BookingController::class, 'calendar'])->name('calendar');
    Route::get('/calendar', [BookingController::class, 'calendar'])->name('bookings.calendar');

    Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
    Route::get('/resources/create', [ResourceController::class, 'create'])->name('resources.create');
    Route::post('/resources', [ResourceController::class, 'store'])->name('resources.store');
    Route::get('/resources/{resource}/edit', [ResourceController::class, 'edit'])->name('resources.edit');
    Route::put('/resources/{resource}', [ResourceController::class, 'update'])->name('resources.update');
    Route::delete('/resources/{resource}', [ResourceController::class, 'destroy'])->name('resources.destroy');

    Route::get('/auspicious', [AuspiciousDateController::class, 'index'])->name('auspicious.index');
    Route::post('/auspicious', [AuspiciousDateController::class, 'store'])->name('auspicious.store');
    Route::delete('/auspicious/{auspiciousDate}', [AuspiciousDateController::class, 'destroy'])->name('auspicious.destroy');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/pdf', [BookingController::class, 'pdf'])->name('bookings.pdf');
    Route::post('/bookings/{booking}/stage', [BookingController::class, 'stage'])->name('bookings.stage');
    Route::post('/bookings/{booking}/deposit', [BookingController::class, 'deposit'])->name('bookings.deposit');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/quotes', [BookingController::class, 'storeQuote'])->name('bookings.quotes.store');
    Route::post('/bookings/{booking}/quotes/{quote}/accept', [BookingController::class, 'acceptQuote'])->name('bookings.quotes.accept');
    Route::post('/bookings/{booking}/schedules', [BookingController::class, 'storeSchedule'])->name('bookings.schedules.store');
    Route::post('/bookings/{booking}/schedules/{schedule}/invoice', [BookingController::class, 'invoiceSchedule'])->name('bookings.schedules.invoice');

    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/create', [PackageController::class, 'create'])->name('packages.create');
    Route::post('/packages', [PackageController::class, 'store'])->name('packages.store');
    Route::get('/packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
    Route::put('/packages/{package}', [PackageController::class, 'update'])->name('packages.update');
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');

    Route::post('/bookings/{booking}/package-quote', [BookingFeatureController::class, 'packageQuote'])->name('bookings.package-quote');
    Route::post('/bookings/{booking}/quote-lines/{line}/plates', [BookingFeatureController::class, 'changePlates'])->name('bookings.quote-lines.plates');
    Route::post('/bookings/{booking}/vendor-payments', [BookingFeatureController::class, 'vendorPayment'])->name('bookings.vendor-payments.store');
    Route::post('/bookings/{booking}/checklist', [BookingFeatureController::class, 'checklist'])->name('bookings.checklist.store');
    Route::post('/bookings/{booking}/checklist/seed', [BookingFeatureController::class, 'seedChecklist'])->name('bookings.checklist.seed');
    Route::post('/bookings/{booking}/checklist/{item}/toggle', [BookingFeatureController::class, 'toggleChecklist'])->name('bookings.checklist.toggle');
});
