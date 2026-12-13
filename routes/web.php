<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReminderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check() && auth()->user()->isSuperAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    return auth()->check() ? redirect()->route('dashboard') : view('landing');
})->name('home');

Route::get('/landing', function () {
    return view('landing');
})->name('landing.public');

Route::get('/lang/{locale}', [LocaleController::class, 'switch'])->name('lang.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('parties', PartyController::class)->except(['store', 'update', 'destroy']);
    Route::post('/parties', [PartyController::class, 'store'])->name('parties.store')->middleware('permission:parties.create');
    Route::match(['put', 'patch'], '/parties/{party}', [PartyController::class, 'update'])->name('parties.update')->middleware('permission:parties.edit');
    Route::delete('/parties/{party}', [PartyController::class, 'destroy'])->name('parties.destroy')->middleware('permission:parties.delete');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('permission:invoices.create');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('permission:invoices.edit');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void')->middleware('permission:invoices.void');
    Route::post('/invoices/{invoice}/credit-notes', [\App\Http\Controllers\CreditNoteController::class, 'store'])->name('invoices.credit-notes.store')->middleware('permission:invoices.edit');
    Route::get('/credit-notes/{creditNote}/pdf', [\App\Http\Controllers\CreditNoteController::class, 'pdf'])->name('credit-notes.pdf');

    Route::get('/parties/{party}/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/parties/{party}/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/parties/{party}/payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('permission:payments.create');
    Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit');
    Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update')->middleware('permission:payments.edit');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy')->middleware('permission:payments.delete');

    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index');
    Route::post('/parties/{party}/remind', [ReminderController::class, 'store'])->name('reminders.store')->middleware('permission:reminders.manage');
});

// Housing society module (only reachable by tenants of type "society")
require __DIR__ . '/society.php';

// Pharmacy module (only reachable by tenants of type "pharmacy")
require __DIR__ . '/pharmacy.php';

// Retail billing + udhari module (only reachable by tenants of type "retail")
require __DIR__ . '/retail.php';

// Clinic module (only reachable by tenants of type "clinic")
require __DIR__ . '/clinic.php';

// Photographer module (only reachable by tenants of type "photographer")
require __DIR__ . '/photographer.php';

// Transport module (only reachable by tenants of type "transport")
require __DIR__ . '/transport.php';

// Tailor module (only reachable by tenants of type "tailor")
require __DIR__ . '/tailor.php';

// Coaching module (only reachable by tenants of type "coaching")
require __DIR__ . '/coaching.php';

// Gym module (only reachable by tenants of type "gym")
require __DIR__ . '/gym.php';

// Events module (only reachable by tenants of type "events")
require __DIR__ . '/events.php';

// Salon module (only reachable by tenants of type "salon")
require __DIR__ . '/salon.php';

// Broker module (only reachable by tenants of type "broker")
require __DIR__ . '/broker.php';

// Agri module (only reachable by tenants of type "agri")
require __DIR__ . '/agri.php';

// Dairy module (only reachable by tenants of type "dairy")
require __DIR__ . '/dairy.php';

// Builder module (only reachable by tenants of type "builder")
require __DIR__ . '/builder.php';

// Platform super-admin area
require __DIR__ . '/admin.php';

// Permission-gated: business settings, summary and staff logins. Any signed-in user can change their own password.
Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/account/password', [\App\Http\Controllers\SettingsController::class, 'passwordForm'])->name('account.password.edit');
    Route::post('/account/password', [\App\Http\Controllers\SettingsController::class, 'password'])
        ->middleware('throttle:6,1')->name('account.password');

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('permission:reports.summary')->group(function () {
        Route::get('/summary', [\App\Http\Controllers\SummaryController::class, 'index'])->name('summary.index');
    });

    Route::middleware('permission:staff.manage')->group(function () {
        Route::get('/staff', [\App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [\App\Http\Controllers\StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/password', [\App\Http\Controllers\StaffController::class, 'resetPassword'])->name('staff.password');
        Route::delete('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'destroy'])->name('staff.destroy');
    });
});

// PDFs: staff download / share from inside the app...
Route::middleware(['auth', 'tenant', 'permission:pdf.share'])->group(function () {
    Route::get('/invoices/{invoice}/pdf', [\App\Http\Controllers\PdfController::class, 'invoice'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/share', [\App\Http\Controllers\PdfController::class, 'shareInvoice'])->name('invoices.share');
    Route::get('/parties/{party}/statement/pdf', [\App\Http\Controllers\PdfController::class, 'statement'])->name('parties.statement.pdf');
    Route::post('/parties/{party}/statement/share', [\App\Http\Controllers\PdfController::class, 'shareStatement'])->name('parties.statement.share');
});

// ...and customers open the 7-day signed links that were sent to them (no login).
Route::middleware(['signed', 'throttle:60,1'])->prefix('s')->group(function () {
    Route::get('/invoice/{invoice}', [\App\Http\Controllers\PublicShareController::class, 'invoice'])->name('share.invoice');
    Route::get('/statement/{party}', [\App\Http\Controllers\PublicShareController::class, 'statement'])->name('share.statement');
    Route::get('/doc/{kind}/{id}', [\App\Http\Controllers\PublicShareController::class, 'document'])->name('share.doc');
});
