<?php

use App\Clinic\Http\Controllers\AppointmentController;
use App\Clinic\Http\Controllers\ClinicServiceController;
use App\Clinic\Http\Controllers\DepartmentController;
use App\Clinic\Http\Controllers\DoctorController;
use App\Clinic\Http\Controllers\PatientController;
use App\Clinic\Http\Controllers\ReminderController;
use App\Clinic\Http\Controllers\VisitController;
use App\Clinic\Http\EnsureClinic;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureClinic::class, 'permission:clinic.manage'])->prefix('clinic')->name('clinic.')->group(function () {
    Route::get('/today', [AppointmentController::class, 'today'])->name('today');
    Route::post('/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments/{appointment}/edit', [AppointmentController::class, 'edit'])->name('appointments.edit');
    Route::put('/appointments/{appointment}', [AppointmentController::class, 'update'])->name('appointments.update');
    Route::post('/appointments/{appointment}/status', [AppointmentController::class, 'status'])->name('appointments.status');

    Route::get('/appointments/{appointment}/consult', [VisitController::class, 'create'])->name('consult.create');
    Route::post('/appointments/{appointment}/consult', [VisitController::class, 'store'])->name('consult.store');
    Route::get('/visits/{visit}/edit', [VisitController::class, 'edit'])->name('visits.edit');
    Route::put('/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');
    Route::get('/visits/{visit}', [VisitController::class, 'show'])->name('visits.show');

    Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
    Route::get('/patients/create', [PatientController::class, 'create'])->name('patients.create');
    Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
    Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');
    Route::get('/patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
    Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
    Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');

    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
    Route::get('/doctors/create', [DoctorController::class, 'create'])->name('doctors.create');
    Route::post('/doctors', [DoctorController::class, 'store'])->name('doctors.store');
    Route::get('/doctors/{doctor}/edit', [DoctorController::class, 'edit'])->name('doctors.edit');
    Route::put('/doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
    Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy'])->name('doctors.destroy');

    Route::get('/services', [ClinicServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ClinicServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ClinicServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ClinicServiceController::class, 'edit'])->name('services.edit');
    Route::put('/services/{service}', [ClinicServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/{service}', [ClinicServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/appointments/{appointment}/remind', [ReminderController::class, 'appointment'])->name('reminders.appointment');
    Route::post('/visits/{visit}/follow-up/remind', [ReminderController::class, 'followUp'])->name('reminders.followup');
    Route::post('/visits/{visit}/follow-up/done', [ReminderController::class, 'followUpDone'])->name('reminders.followup.done');
});
