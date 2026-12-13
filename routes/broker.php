<?php

use App\Broker\Http\Controllers\DealController;
use App\Broker\Http\Controllers\LeadController;
use App\Broker\Http\Controllers\PropertyController;
use App\Broker\Http\Controllers\VisitController;
use App\Broker\Http\EnsureBroker;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureBroker::class, 'permission:broker.manage'])->prefix('broker')->name('broker.')->group(function () {
    Route::get('/', [LeadController::class, 'followups'])->name('followups');
    Route::get('/followups', [LeadController::class, 'followups'])->name('followups.index');
    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::get('/deals', [DealController::class, 'index'])->name('deals.index');

    Route::get('/leads/import', [\App\Broker\Http\Controllers\ImportController::class, 'form'])->name('leads.import');
    Route::post('/leads/import', [\App\Broker\Http\Controllers\ImportController::class, 'store'])->name('leads.import.store');
    Route::get('/rentals', [\App\Broker\Http\Controllers\RentalController::class, 'index'])->name('rentals.index');
    Route::post('/rentals', [\App\Broker\Http\Controllers\RentalController::class, 'store'])->name('rentals.store');
    Route::post('/rentals/{rental}/pay', [\App\Broker\Http\Controllers\RentalController::class, 'pay'])->name('rentals.pay');
    Route::delete('/rentals/{rental}', [\App\Broker\Http\Controllers\RentalController::class, 'destroy'])->name('rentals.destroy');

    Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
    Route::get('/leads/create', [LeadController::class, 'create'])->name('leads.create');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::get('/leads/{lead}', [LeadController::class, 'show'])->name('leads.show');
    Route::get('/leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
    Route::post('/leads/{lead}/properties', [LeadController::class, 'linkProperty'])->name('leads.properties.link');
    Route::delete('/leads/{lead}/properties/{property}', [LeadController::class, 'unlinkProperty'])->name('leads.properties.unlink');
    Route::post('/leads/{lead}/visits', [VisitController::class, 'store'])->name('leads.visits.store');
    Route::post('/leads/{lead}/deal', [DealController::class, 'store'])->name('leads.deal.store');

    Route::post('/visits/{visit}/feedback', [VisitController::class, 'feedback'])->name('visits.feedback');

    Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{property}', [PropertyController::class, 'update'])->name('properties.update');
    Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');
});
