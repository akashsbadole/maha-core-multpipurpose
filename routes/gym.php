<?php

use App\Gym\Http\Controllers\MembershipController;
use App\Gym\Http\Controllers\PlanController;
use App\Gym\Http\EnsureGym;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureGym::class, 'permission:gym.manage'])->prefix('gym')->name('gym.')->group(function () {
    Route::get('/plans', [PlanController::class, 'index'])->name('plans.index');
    Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');
    Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->name('plans.update');
    Route::delete('/plans/{plan}', [PlanController::class, 'destroy'])->name('plans.destroy');

    Route::get('/checkin', [MembershipController::class, 'checkinPage'])->name('checkin.page');
    Route::post('/checkin', [MembershipController::class, 'checkin'])->name('checkin.store');
    Route::get('/lists', [MembershipController::class, 'lists'])->name('memberships.lists');

    Route::get('/memberships', [MembershipController::class, 'index'])->name('memberships.index');
    Route::get('/memberships/create', [MembershipController::class, 'create'])->name('memberships.create');
    Route::post('/memberships', [MembershipController::class, 'store'])->name('memberships.store');
    Route::get('/memberships/{membership}', [MembershipController::class, 'show'])->name('memberships.show');
    Route::post('/memberships/{membership}/renew', [MembershipController::class, 'renew'])->name('memberships.renew');
    Route::post('/memberships/{membership}/freeze', [MembershipController::class, 'freeze'])->name('memberships.freeze');
});
