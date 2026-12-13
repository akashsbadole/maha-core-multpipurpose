<?php

use App\Builder\Http\Controllers\FileController;
use App\Builder\Http\Controllers\LabourController;
use App\Builder\Http\Controllers\ProjectController;
use App\Builder\Http\Controllers\WorkerController;
use App\Builder\Http\EnsureBuilder;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureBuilder::class, 'permission:builder.manage'])->prefix('builder')->name('builder.')->group(function () {
    Route::get('/', [ProjectController::class, 'index'])->name('home');
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/budgets', [ProjectController::class, 'budgets'])->name('projects.budgets');
    Route::post('/projects/{project}/expenses', [ProjectController::class, 'expense'])->name('projects.expenses.store');
    Route::post('/projects/{project}/milestones', [ProjectController::class, 'milestone'])->name('projects.milestones.store');
    Route::post('/projects/{project}/milestones/{milestone}/invoice', [ProjectController::class, 'invoiceMilestone'])->name('projects.milestones.invoice');
    Route::post('/projects/{project}/stock', [ProjectController::class, 'stock'])->name('projects.stock.store');
    Route::post('/projects/{project}/reports', [ProjectController::class, 'report'])->name('projects.reports.store');
    Route::post('/projects/{project}/boq', [\App\Builder\Http\Controllers\BoqController::class, 'store'])->name('projects.boq.store');
    Route::delete('/projects/{project}/boq/{item}', [\App\Builder\Http\Controllers\BoqController::class, 'destroy'])->name('projects.boq.destroy');
    Route::post('/projects/{project}/boq/apply-budgets', [\App\Builder\Http\Controllers\BoqController::class, 'applyBudgets'])->name('projects.boq.apply');
    Route::post('/milestones/{milestone}/running-bills', [\App\Builder\Http\Controllers\RunningBillController::class, 'store'])->name('milestones.running-bills.store');
    Route::post('/running-bills/{bill}/invoice', [\App\Builder\Http\Controllers\RunningBillController::class, 'invoice'])->name('running-bills.invoice');

    Route::get('/workers', [WorkerController::class, 'index'])->name('workers.index');
    Route::get('/workers/create', [WorkerController::class, 'create'])->name('workers.create');
    Route::post('/workers', [WorkerController::class, 'store'])->name('workers.store');
    Route::get('/workers/{worker}/edit', [WorkerController::class, 'edit'])->name('workers.edit');
    Route::put('/workers/{worker}', [WorkerController::class, 'update'])->name('workers.update');
    Route::delete('/workers/{worker}', [WorkerController::class, 'destroy'])->name('workers.destroy');

    Route::get('/attendance', [LabourController::class, 'attendance'])->name('labour.attendance');
    Route::post('/attendance', [LabourController::class, 'mark'])->name('labour.mark');
    Route::get('/wages', [LabourController::class, 'wages'])->name('labour.wages');
    Route::post('/wages/advance', [LabourController::class, 'advance'])->name('labour.advance');
    Route::post('/wages/payout', [LabourController::class, 'payout'])->name('labour.payout');
    Route::post('/wages/pay-vendor', [LabourController::class, 'payVendor'])->name('labour.pay-vendor');

    Route::get('/files/{path}', [FileController::class, 'show'])->where('path', '.*')->name('files.show');
});
