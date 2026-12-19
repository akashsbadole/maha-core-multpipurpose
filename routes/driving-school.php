<?php

use App\DrivingSchool\Http\Controllers\DrivingSchoolController;
use App\DrivingSchool\Http\EnsureDrivingSchool;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant', EnsureDrivingSchool::class, 'permission:driving_school.manage'])
    ->prefix('driving-school')
    ->name('driving-school.')
    ->group(function () {
        Route::get('/', [DrivingSchoolController::class, 'index'])->name('index');

        Route::get('/courses', [DrivingSchoolController::class, 'courses'])->name('courses.index');
        Route::get('/courses/create', [DrivingSchoolController::class, 'createCourse'])->name('courses.create');
        Route::post('/courses', [DrivingSchoolController::class, 'storeCourse'])->name('courses.store');
        Route::get('/courses/{course}/edit', [DrivingSchoolController::class, 'editCourse'])->name('courses.edit');
        Route::put('/courses/{course}', [DrivingSchoolController::class, 'updateCourse'])->name('courses.update');
        Route::post('/courses/{course}/toggle-active', [DrivingSchoolController::class, 'toggleCourse'])->name('courses.toggle');

        Route::get('/students', [DrivingSchoolController::class, 'students'])->name('students.index');
        Route::get('/students/create', [DrivingSchoolController::class, 'createStudent'])->name('students.create');
        Route::post('/students', [DrivingSchoolController::class, 'storeStudent'])->name('students.store');
        Route::get('/students/{student}', [DrivingSchoolController::class, 'showStudent'])->name('students.show');
        Route::post('/students/{student}/license/{kind}', [DrivingSchoolController::class, 'saveLicense'])->name('students.license');

        Route::get('/instructors', [DrivingSchoolController::class, 'instructors'])->name('instructors.index');
        Route::post('/instructors', [DrivingSchoolController::class, 'storeInstructor'])->name('instructors.store');
        Route::post('/instructors/{instructor}/toggle-active', [DrivingSchoolController::class, 'toggleInstructor'])->name('instructors.toggle');

        Route::get('/vehicles', [DrivingSchoolController::class, 'vehicles'])->name('vehicles.index');
        Route::post('/vehicles', [DrivingSchoolController::class, 'storeVehicle'])->name('vehicles.store');
        Route::post('/vehicles/{vehicle}/toggle-active', [DrivingSchoolController::class, 'toggleVehicle'])->name('vehicles.toggle');

        Route::get('/lessons', [DrivingSchoolController::class, 'lessons'])->name('lessons.index');
        Route::post('/lessons', [DrivingSchoolController::class, 'storeLesson'])->name('lessons.store');
        Route::post('/lessons/{lesson}/attendance', [DrivingSchoolController::class, 'markAttendance'])->name('lessons.attendance');
        Route::post('/lessons/{lesson}/cancel', [DrivingSchoolController::class, 'cancelLesson'])->name('lessons.cancel');
    });
