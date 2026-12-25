<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceThemeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\PartyController;
use App\Http\Controllers\PasswordResetController;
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

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware(['auth', 'tenant'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/parties', [PartyController::class, 'index'])->name('parties.index')->middleware('permission:parties.view');
    Route::get('/parties/create', [PartyController::class, 'create'])->name('parties.create')->middleware('permission:parties.create');
    Route::post('/parties', [PartyController::class, 'store'])->name('parties.store')->middleware('permission:parties.create');
    Route::post('/parties/import-csv', [PartyController::class, 'importCsv'])->name('parties.import-csv')->middleware('permission:parties.create');
    Route::get('/parties/{party}', [PartyController::class, 'show'])->name('parties.show')->middleware('permission:parties.view');
    Route::get('/parties/{party}/edit', [PartyController::class, 'edit'])->name('parties.edit')->middleware('permission:parties.edit');
    Route::match(['put', 'patch'], '/parties/{party}', [PartyController::class, 'update'])->name('parties.update')->middleware('permission:parties.edit');
    Route::delete('/parties/{party}', [PartyController::class, 'destroy'])->name('parties.destroy')->middleware('permission:parties.delete');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('permission:invoices.view');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('permission:invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('permission:invoices.create');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit')->middleware('permission:invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update')->middleware('permission:invoices.edit');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->middleware('permission:invoices.view');
    Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void')->middleware('permission:invoices.void');
    Route::post('/invoices/{invoice}/convert-to-invoice', [InvoiceController::class, 'convertToInvoice'])->name('invoices.convert')->middleware('permission:invoices.create');
    Route::post('/invoices/{invoice}/credit-notes', [\App\Http\Controllers\CreditNoteController::class, 'store'])->name('invoices.credit-notes.store')->middleware('permission:invoices.edit');
    Route::post('/invoices/{invoice}/attachments', [\App\Http\Controllers\InvoiceAttachmentController::class, 'store'])->name('invoices.attachments.store')->middleware('permission:invoices.edit');
    Route::get('/invoice-attachments/{attachment}/download', [\App\Http\Controllers\InvoiceAttachmentController::class, 'download'])->name('invoices.attachments.download')->middleware('permission:invoices.view');
    Route::delete('/invoice-attachments/{attachment}', [\App\Http\Controllers\InvoiceAttachmentController::class, 'destroy'])->name('invoices.attachments.destroy')->middleware('permission:invoices.edit');
    Route::get('/credit-notes', [\App\Http\Controllers\CreditNoteController::class, 'index'])->name('credit-notes.index')->middleware('permission:invoices.view');
    Route::get('/credit-notes/{creditNote}/pdf', [\App\Http\Controllers\CreditNoteController::class, 'pdf'])->name('credit-notes.pdf')->middleware('permission:pdf.share');
    Route::patch('/credit-notes/{creditNote}', [\App\Http\Controllers\CreditNoteController::class, 'update'])->name('credit-notes.update')->middleware('permission:invoices.edit');

    Route::get('/parties/{party}/payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('permission:payments.view');
    Route::get('/parties/{party}/payments/create', [PaymentController::class, 'create'])->name('payments.create')->middleware('permission:payments.create');
    Route::post('/parties/{party}/payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('permission:payments.create');
    Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->name('payments.edit')->middleware('permission:payments.edit');
    Route::put('/payments/{payment}', [PaymentController::class, 'update'])->name('payments.update')->middleware('permission:payments.edit');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy')->middleware('permission:payments.delete');

    Route::get('/reminders', [ReminderController::class, 'index'])->name('reminders.index')->middleware('permission:reminders.manage');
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

// Driving school module (only reachable by tenants of type "driving_school")
require __DIR__ . '/driving-school.php';

// Platform super-admin area
require __DIR__ . '/admin.php';

// Permission-gated: business settings, summary and staff logins. Any signed-in user can change their own password.
Route::middleware(['auth', 'tenant'])->group(function () {
    Route::get('/account/password', [\App\Http\Controllers\SettingsController::class, 'passwordForm'])->name('account.password.edit');
    Route::post('/account/password', [\App\Http\Controllers\SettingsController::class, 'password'])
        ->middleware('throttle:6,1')->name('account.password');
    Route::post('/account/email', [\App\Http\Controllers\SettingsController::class, 'updateEmail'])
        ->middleware('throttle:10,1')->name('account.email');

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])->name('settings.update');

        Route::get('/settings/invoice-theme', [InvoiceThemeController::class, 'edit'])->name('invoice-theme.edit');
        Route::put('/settings/invoice-theme', [InvoiceThemeController::class, 'update'])->name('invoice-theme.update');

        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');

        Route::get('/recurring-invoices', [\App\Http\Controllers\RecurringInvoiceController::class, 'index'])->name('recurring-invoices.index');
        Route::post('/recurring-invoices', [\App\Http\Controllers\RecurringInvoiceController::class, 'store'])->name('recurring-invoices.store');
        Route::put('/recurring-invoices/{recurringInvoice}', [\App\Http\Controllers\RecurringInvoiceController::class, 'update'])->name('recurring-invoices.update');
        Route::patch('/recurring-invoices/{recurringInvoice}/toggle', [\App\Http\Controllers\RecurringInvoiceController::class, 'toggle'])->name('recurring-invoices.toggle');
        Route::delete('/recurring-invoices/{recurringInvoice}', [\App\Http\Controllers\RecurringInvoiceController::class, 'destroy'])->name('recurring-invoices.destroy');

        Route::get('/items', [\App\Http\Controllers\ItemController::class, 'index'])->name('items.index');
        Route::post('/items', [\App\Http\Controllers\ItemController::class, 'store'])->name('items.store');
        Route::post('/items/import-csv', [\App\Http\Controllers\ItemController::class, 'importCsv'])->name('items.import-csv');
        Route::put('/items/{item}', [\App\Http\Controllers\ItemController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [\App\Http\Controllers\ItemController::class, 'destroy'])->name('items.destroy');
    });

    Route::middleware('permission:reports.summary')->group(function () {
        Route::get('/summary', [\App\Http\Controllers\SummaryController::class, 'index'])->name('summary.index');
        Route::get('/reports/outstanding', [\App\Http\Controllers\ReportsController::class, 'outstanding'])->name('reports.outstanding');
        Route::get('/reports/sales', [\App\Http\Controllers\ReportsController::class, 'sales'])->name('reports.sales');
        Route::get('/reports/party-ledger', [\App\Http\Controllers\ReportsController::class, 'partyLedger'])->name('reports.party-ledger');
    });

    Route::middleware('permission:staff.manage')->group(function () {
        Route::get('/staff', [\App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff', [\App\Http\Controllers\StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{user}/password', [\App\Http\Controllers\StaffController::class, 'resetPassword'])->name('staff.password');
        Route::delete('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'destroy'])->name('staff.destroy');
    });

    Route::middleware('permission:support.use')->group(function () {
        Route::get('/support', [\App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
        Route::get('/support/create', [\App\Http\Controllers\SupportController::class, 'create'])->name('support.create');
        Route::post('/support', [\App\Http\Controllers\SupportController::class, 'store'])->name('support.store');
        Route::get('/support/{id}', [\App\Http\Controllers\SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{id}/reply', [\App\Http\Controllers\SupportController::class, 'reply'])->name('support.replies.store');
        Route::post('/support/{id}/close', [\App\Http\Controllers\SupportController::class, 'close'])->name('support.close');
        Route::post('/support/{id}/reopen', [\App\Http\Controllers\SupportController::class, 'reopen'])->name('support.reopen');
    });

    // Catalogue: any signed-in tenant user can view; writes need catalogue.manage.
    Route::get('/catalogue', [\App\Catalogue\Http\Controllers\EntryController::class, 'index'])->name('catalogue.entries.index');
    Route::get('/catalogue/enquiries', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'index'])->name('catalogue.enquiries.index');
    Route::get('/catalogue/enquiries/{enquiry}', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'show'])->name('catalogue.enquiries.show');

    Route::middleware('permission:catalogue.manage')->group(function () {
        Route::get('/catalogue/create', [\App\Catalogue\Http\Controllers\EntryController::class, 'create'])->name('catalogue.entries.create');
        Route::post('/catalogue', [\App\Catalogue\Http\Controllers\EntryController::class, 'store'])->name('catalogue.entries.store');
        Route::get('/catalogue/{entry}/edit', [\App\Catalogue\Http\Controllers\EntryController::class, 'edit'])->name('catalogue.entries.edit');
        Route::put('/catalogue/{entry}', [\App\Catalogue\Http\Controllers\EntryController::class, 'update'])->name('catalogue.entries.update');
        Route::delete('/catalogue/{entry}', [\App\Catalogue\Http\Controllers\EntryController::class, 'destroy'])->name('catalogue.entries.destroy');
        Route::post('/catalogue/{entry}/toggle-active', [\App\Catalogue\Http\Controllers\EntryController::class, 'toggleActive'])->name('catalogue.entries.toggle-active');
        Route::post('/catalogue/publish-toggle', [\App\Catalogue\Http\Controllers\EntryController::class, 'publish'])->name('catalogue.publish');
        Route::put('/catalogue/settings', [\App\Catalogue\Http\Controllers\EntryController::class, 'updateSettings'])->name('catalogue.settings.update');

        Route::get('/catalogue/enquiries-create', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'create'])->name('catalogue.enquiries.create');
        Route::post('/catalogue/enquiries', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'store'])->name('catalogue.enquiries.store');
        Route::put('/catalogue/enquiries/{enquiry}/status', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'updateStatus'])->name('catalogue.enquiries.status');
        Route::post('/catalogue/enquiries/{enquiry}/convert', [\App\Catalogue\Http\Controllers\EnquiryController::class, 'convert'])->name('catalogue.enquiries.convert');
    });
});

// PDFs: staff download / share from inside the app...
Route::middleware(['auth', 'tenant', 'permission:pdf.share'])->group(function () {
    Route::get('/invoices/{invoice}/pdf', [\App\Http\Controllers\PdfController::class, 'invoice'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/share', [\App\Http\Controllers\PdfController::class, 'shareInvoice'])->name('invoices.share');
    Route::post('/invoices/{invoice}/email', [\App\Http\Controllers\PdfController::class, 'emailInvoice'])->name('invoices.email');
    Route::post('/invoices/{invoice}/send-email', [\App\Http\Controllers\PdfController::class, 'sendInvoiceEmail'])->name('invoices.send-email');
    Route::get('/parties/{party}/statement/pdf', [\App\Http\Controllers\PdfController::class, 'statement'])->name('parties.statement.pdf');
    Route::post('/parties/{party}/statement/share', [\App\Http\Controllers\PdfController::class, 'shareStatement'])->name('parties.statement.share');
    Route::get('/payments/{payment}/receipt/pdf', [\App\Http\Controllers\PdfController::class, 'receipt'])->name('payments.receipt.pdf');
    Route::post('/payments/{payment}/receipt/share', [\App\Http\Controllers\PdfController::class, 'shareReceipt'])->name('payments.receipt.share');
});

// ...and customers open the 7-day signed links that were sent to them (no login).
Route::middleware(['signed', 'throttle:60,1'])->prefix('s')->group(function () {
    Route::get('/invoice/{invoice}', [\App\Http\Controllers\PublicShareController::class, 'invoice'])->name('share.invoice');
    Route::get('/statement/{party}', [\App\Http\Controllers\PublicShareController::class, 'statement'])->name('share.statement');
    Route::get('/receipt/{payment}', [\App\Http\Controllers\PublicShareController::class, 'receipt'])->name('share.receipt');
    Route::get('/doc/{kind}/{id}', [\App\Http\Controllers\PublicShareController::class, 'document'])->name('share.doc');
});

// Public business catalogues (no login; only for published tenants).
Route::get('/catalog/{slug}', [\App\Catalogue\Http\Controllers\PublicCatalogController::class, 'show'])->name('catalogue.public.show');
Route::post('/catalog/{slug}/enquiries', [\App\Catalogue\Http\Controllers\PublicCatalogController::class, 'store'])->middleware('throttle:10,1')->name('catalogue.public.store');
Route::get('/catalog/{slug}/photo/{entry}', [\App\Catalogue\Http\Controllers\PublicCatalogController::class, 'photo'])->name('catalogue.public.photo');
Route::get('/catalog/{slug}/doctor/{doctor}/photo', [\App\Catalogue\Http\Controllers\PublicCatalogController::class, 'doctorPhoto'])->name('catalogue.public.doctor-photo');

// Public financial calculators (SEO funnel — no auth, no tenancy).
Route::get('/calculators/emi', [\App\Http\Controllers\PublicCalculatorController::class, 'emi'])->name('calculators.emi');
Route::get('/calculators/gst', [\App\Http\Controllers\PublicCalculatorController::class, 'gst'])->name('calculators.gst');
Route::get('/calculators/interest', [\App\Http\Controllers\PublicCalculatorController::class, 'interest'])->name('calculators.interest');
Route::get('/calculators/sip', [\App\Http\Controllers\PublicCalculatorController::class, 'sip'])->name('calculators.sip');
Route::get('/calculators/ppf', [\App\Http\Controllers\PublicCalculatorController::class, 'ppf'])->name('calculators.ppf');
Route::get('/calculators/income-tax', [\App\Http\Controllers\PublicCalculatorController::class, 'incomeTax'])->name('calculators.income-tax');
Route::get('/calculators/loan/{type}', [\App\Http\Controllers\PublicCalculatorController::class, 'loan'])->name('calculators.loan');
Route::get('/calculators/step-up-sip', [\App\Http\Controllers\PublicCalculatorController::class, 'stepUpSip'])->name('calculators.step-up-sip');
    Route::get('/calculators/epf', [\App\Http\Controllers\PublicCalculatorController::class, 'epf'])->name('calculators.epf');
    Route::get('/calculators/nps', [\App\Http\Controllers\PublicCalculatorController::class, 'nps'])->name('calculators.nps');
    Route::get('/calculators/gratuity', [\App\Http\Controllers\PublicCalculatorController::class, 'gratuity'])->name('calculators.gratuity');
    Route::get('/calculators/retirement', [\App\Http\Controllers\PublicCalculatorController::class, 'retirement'])->name('calculators.retirement');
    Route::get('/calculators/lumpsum', [\App\Http\Controllers\PublicCalculatorController::class, 'lumpsum'])->name('calculators.lumpsum');
    Route::get('/calculators/cagr', [\App\Http\Controllers\PublicCalculatorController::class, 'cagr'])->name('calculators.cagr');
    Route::get('/calculators/xirr', [\App\Http\Controllers\PublicCalculatorController::class, 'xirr'])->name('calculators.xirr');
    Route::get('/calculators/credit-card-repayment', [\App\Http\Controllers\PublicCalculatorController::class, 'creditCardRepayment'])->name('calculators.credit-card-repayment');
    Route::get('/calculators/loan-prepayment', [\App\Http\Controllers\PublicCalculatorController::class, 'loanPrepayment'])->name('calculators.loan-prepayment');
    Route::get('/calculators/take-home-salary', [\App\Http\Controllers\PublicCalculatorController::class, 'takeHomeSalary'])->name('calculators.take-home-salary');

    // OTP: gated by auth + tenant. SMS/WhatsApp channels are paid-only (OtpService enforces this).
    Route::middleware(['auth', 'tenant'])->group(function () {
        Route::get('/otp/request', [OtpController::class, 'showRequest'])->name('otp.request');
        Route::post('/otp/request', [OtpController::class, 'request'])->name('otp.send')->middleware('throttle:5,1');
        Route::get('/otp/verify', [OtpController::class, 'showVerify'])->name('otp.verify');
        Route::post('/otp/verify', [OtpController::class, 'verify'])->name('otp.check')->middleware('throttle:10,1');
    });

// Public free tools (no auth, no tenancy).
Route::get('/free-invoice-generator', [\App\Http\Controllers\FreeInvoiceGeneratorController::class, 'show'])->name('tools.invoice-generator');
Route::post('/free-invoice-generator/preview', [\App\Http\Controllers\FreeInvoiceGeneratorController::class, 'preview'])->middleware('throttle:30,1')->name('tools.invoice-generator.preview');
Route::post('/free-invoice-generator', [\App\Http\Controllers\FreeInvoiceGeneratorController::class, 'generate'])->middleware('throttle:20,1')->name('tools.invoice-generator.generate');
