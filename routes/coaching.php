<?php

use App\Coaching\Http\Controllers\AttendanceController;
use App\Coaching\Http\Controllers\BatchController;
use App\Coaching\Http\Controllers\BillingController;
use App\Coaching\Http\Controllers\EnquiryController;
use App\Coaching\Http\Controllers\NoticeController;
use App\Coaching\Http\Controllers\StudentDocumentController;
use App\Coaching\Http\Controllers\StudentController;
use App\Coaching\Http\Controllers\TeacherController;
use App\Coaching\Http\Controllers\TestController;
use App\Coaching\Http\EnsureCoaching;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureCoaching::class, 'permission:coaching.manage'])->prefix('coaching')->name('coaching.')->group(function () {
    Route::get('/batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('/batches/create', [BatchController::class, 'create'])->name('batches.create');
    Route::post('/batches', [BatchController::class, 'store'])->name('batches.store');
    Route::get('/batches/{batch}/edit', [BatchController::class, 'edit'])->name('batches.edit');
    Route::put('/batches/{batch}', [BatchController::class, 'update'])->name('batches.update');
    Route::delete('/batches/{batch}', [BatchController::class, 'destroy'])->name('batches.destroy');

    Route::get('/teachers', [TeacherController::class, 'index'])->name('teachers.index');
    Route::get('/teachers/create', [TeacherController::class, 'create'])->name('teachers.create');
    Route::post('/teachers', [TeacherController::class, 'store'])->name('teachers.store');
    Route::get('/teachers/{teacher}/edit', [TeacherController::class, 'edit'])->name('teachers.edit');
    Route::put('/teachers/{teacher}', [TeacherController::class, 'update'])->name('teachers.update');
    Route::delete('/teachers/{teacher}', [TeacherController::class, 'destroy'])->name('teachers.destroy');
    Route::post('/teachers/{teacher}/payout', [TeacherController::class, 'payout'])->name('teachers.payout');

    Route::get('/students/import', [StudentController::class, 'importForm'])->name('students.import');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import.store');
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/{student}', [StudentController::class, 'show'])->name('students.show');
    Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
    Route::post('/students/{student}/enroll', [StudentController::class, 'enroll'])->name('students.enroll');
    Route::post('/students/{student}/readmit', [StudentDocumentController::class, 'readmit'])->name('students.readmit');
    Route::get('/students/{student}/report.pdf', [StudentDocumentController::class, 'report'])->name('students.report');
    Route::post('/students/{student}/certificate.pdf', [StudentDocumentController::class, 'certificate'])->name('students.certificate');

    Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');
    Route::post('/notices', [NoticeController::class, 'storeNotice'])->name('notices.store');
    Route::delete('/notices/{notice}', [NoticeController::class, 'destroyNotice'])->name('notices.destroy');
    Route::post('/homework', [NoticeController::class, 'storeHomework'])->name('homework.store');
    Route::delete('/homework/{homework}', [NoticeController::class, 'destroyHomework'])->name('homework.destroy');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/run', [BillingController::class, 'run'])->name('billing.run');
    Route::post('/billing/instalment', [BillingController::class, 'instalment'])->name('billing.instalment');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'mark'])->name('attendance.mark');

    Route::get('/tests', [TestController::class, 'index'])->name('tests.index');
    Route::post('/tests', [TestController::class, 'store'])->name('tests.store');
    Route::get('/tests/{test}', [TestController::class, 'show'])->name('tests.show');
    Route::post('/tests/{test}/marks', [TestController::class, 'marks'])->name('tests.marks');

    Route::get('/enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::get('/enquiries/create', [EnquiryController::class, 'create'])->name('enquiries.create');
    Route::post('/enquiries', [EnquiryController::class, 'store'])->name('enquiries.store');
    Route::get('/enquiries/{enquiry}/edit', [EnquiryController::class, 'edit'])->name('enquiries.edit');
    Route::put('/enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
    Route::delete('/enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');
});
