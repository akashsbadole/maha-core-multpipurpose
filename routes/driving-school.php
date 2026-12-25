<?php

use App\DrivingSchool\Http\Controllers\DrivingSchoolController;
use App\DrivingSchool\Http\EnsureDrivingSchool;
use Illuminate\Support\Facades\Route;

$readPermissions = 'permission:driving_school.view,driving_school.operate,driving_school.manage';
$operatePermissions = 'permission:driving_school.operate,driving_school.manage';

Route::middleware(['auth', 'tenant', EnsureDrivingSchool::class, $readPermissions])
    ->prefix('driving-school')
    ->name('driving-school.')
    ->group(function () use ($operatePermissions) {
        Route::get('/', [DrivingSchoolController::class, 'index'])->name('index');
        Route::get('/lessons', [DrivingSchoolController::class, 'lessons'])->name('lessons.index');

        // Day-to-day operations: owner or staff with operate permission.
        // Student records stay out of the read-only viewer portal.
        Route::middleware($operatePermissions)->group(function () {
            Route::get('/students', [DrivingSchoolController::class, 'students'])->name('students.index');
            Route::get('/students/create', [DrivingSchoolController::class, 'createStudent'])->name('students.create');
            Route::post('/students', [DrivingSchoolController::class, 'storeStudent'])->name('students.store');
            Route::post('/students/{student}/license/{kind}', [DrivingSchoolController::class, 'saveLicense'])->name('students.license');
            // Registered after /students/create so "create" is not bound as a student id.
            Route::get('/students/{student}', [DrivingSchoolController::class, 'showStudent'])->name('students.show');

            Route::post('/lessons', [DrivingSchoolController::class, 'storeLesson'])->name('lessons.store');
            Route::post('/lessons/{lesson}/attendance', [DrivingSchoolController::class, 'markAttendance'])->name('lessons.attendance');
            Route::post('/lessons/{lesson}/cancel', [DrivingSchoolController::class, 'cancelLesson'])->name('lessons.cancel');
        });

        // Module setup: owner or staff explicitly granted manage permission.
        Route::middleware('permission:driving_school.manage')->group(function () {
            Route::get('/courses', [DrivingSchoolController::class, 'courses'])->name('courses.index');
            Route::get('/instructors', [DrivingSchoolController::class, 'instructors'])->name('instructors.index');
            Route::get('/vehicles', [DrivingSchoolController::class, 'vehicles'])->name('vehicles.index');
            Route::get('/courses/create', [DrivingSchoolController::class, 'createCourse'])->name('courses.create');
            Route::post('/courses', [DrivingSchoolController::class, 'storeCourse'])->name('courses.store');
            Route::get('/courses/{course}/edit', [DrivingSchoolController::class, 'editCourse'])->name('courses.edit');
            Route::put('/courses/{course}', [DrivingSchoolController::class, 'updateCourse'])->name('courses.update');
            Route::post('/courses/{course}/toggle-active', [DrivingSchoolController::class, 'toggleCourse'])->name('courses.toggle');

            Route::post('/instructors', [DrivingSchoolController::class, 'storeInstructor'])->name('instructors.store');
            Route::post('/instructors/{instructor}/toggle-active', [DrivingSchoolController::class, 'toggleInstructor'])->name('instructors.toggle');

            Route::post('/vehicles', [DrivingSchoolController::class, 'storeVehicle'])->name('vehicles.store');
            Route::post('/vehicles/{vehicle}/toggle-active', [DrivingSchoolController::class, 'toggleVehicle'])->name('vehicles.toggle');
        });
    });
