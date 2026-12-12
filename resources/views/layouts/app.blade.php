<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php $brandName = $tenant->name ?? config('app.name'); @endphp
<header class="app-header nav no-print">
    <div class="app-header-inner">
        <span class="brand-block">
            <span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $brandName), 0, 1)) }}</span>
            <span class="brand">{{ $brandName }}</span>
        </span>
        <nav class="app-nav" aria-label="Primary">
            <div class="app-nav-row">
                <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>{{ __('messages.nav_dashboard') }}</a>
                <a href="{{ route('parties.index') }}" @if (request()->routeIs('parties.index')) aria-current="page" @endif>{{ __('messages.nav_parties') }}</a>
                <a href="{{ route('invoices.index') }}" @if (request()->routeIs('invoices.index')) aria-current="page" @endif>{{ __('messages.nav_invoices') }}</a>
                <a href="{{ route('reminders.index') }}" @if (request()->routeIs('reminders.index')) aria-current="page" @endif>{{ __('messages.nav_reminders') }}</a>
            </div>
            @if (($tenant->business_type ?? null) === 'society')
                <div class="app-nav-row app-nav-module" role="group" aria-label="{{ __('messages.type_' . $tenant->business_type) }}">
                    <a href="{{ route('society.flats.index') }}" @if (request()->routeIs('society.flats.index')) aria-current="page" @endif>{{ __('society.flats_title') }}</a>
                    <a href="{{ route('society.charges.index') }}" @if (request()->routeIs('society.charges.index')) aria-current="page" @endif>{{ __('society.charges_title') }}</a>
                    <a href="{{ route('society.billing.index') }}" @if (request()->routeIs('society.billing.index')) aria-current="page" @endif>{{ __('society.billing_title') }}</a>
                    <a href="{{ route('society.complaints.index') }}" @if (request()->routeIs('society.complaints.index')) aria-current="page" @endif>{{ __('society.complaints_title') }}</a>
                    <a href="{{ route('society.notices.index') }}" @if (request()->routeIs('society.notices.index')) aria-current="page" @endif>{{ __('society.notices_title') }}</a>
                </div>
            @endif
            @if (($tenant->business_type ?? null) === 'pharmacy')
                <div class="app-nav-row app-nav-module" role="group" aria-label="{{ __('messages.type_' . $tenant->business_type) }}">
                    <a href="{{ route('pharmacy.sale.create') }}" @if (request()->routeIs('pharmacy.sale.create')) aria-current="page" @endif><strong>{{ __('pharmacy.nav_sale') }}</strong></a>
                    <a href="{{ route('pharmacy.sales.index') }}" @if (request()->routeIs('pharmacy.sales.index')) aria-current="page" @endif>{{ __('pharmacy.sales_title') }}</a>
                    <a href="{{ route('pharmacy.products.index') }}" @if (request()->routeIs('pharmacy.products.index')) aria-current="page" @endif>{{ __('pharmacy.products_title') }}</a>
                    <a href="{{ route('pharmacy.stock.index') }}" @if (request()->routeIs('pharmacy.stock.index')) aria-current="page" @endif>{{ __('pharmacy.stock_title') }}</a>
                    <a href="{{ route('pharmacy.alerts.index') }}" @if (request()->routeIs('pharmacy.alerts.index')) aria-current="page" @endif>{{ __('pharmacy.alerts_title') }}</a>
                    <a href="{{ route('pharmacy.refills.index') }}" @if (request()->routeIs('pharmacy.refills.index')) aria-current="page" @endif>{{ __('pharmacy.refills_title') }}</a>
                </div>
            @endif
            @if (($tenant->business_type ?? null) === 'retail')
                <div class="app-nav-row app-nav-module" role="group" aria-label="{{ __('messages.type_' . $tenant->business_type) }}">
                    <a href="{{ route('retail.bill.create') }}" @if (request()->routeIs('retail.bill.create')) aria-current="page" @endif><strong>{{ __('retail.nav_bill') }}</strong></a>
                    <a href="{{ route('retail.bills.index') }}" @if (request()->routeIs('retail.bills.index')) aria-current="page" @endif>{{ __('retail.bills_title') }}</a>
                    <a href="{{ route('retail.items.index') }}" @if (request()->routeIs('retail.items.index')) aria-current="page" @endif>{{ __('retail.items_title') }}</a>
                    <a href="{{ route('retail.collections.index') }}" @if (request()->routeIs('retail.collections.index')) aria-current="page" @endif>{{ __('retail.collections_title') }}</a>
                </div>
            @endif
            @if (($tenant->business_type ?? null) === 'clinic')
                <div class="app-nav-row app-nav-module" role="group" aria-label="{{ __('messages.type_' . $tenant->business_type) }}">
                    <a href="{{ route('clinic.today') }}" @if (request()->routeIs('clinic.today')) aria-current="page" @endif><strong>{{ __('clinic.nav_today') }}</strong></a>
                    <a href="{{ route('clinic.patients.index') }}" @if (request()->routeIs('clinic.patients.index')) aria-current="page" @endif>{{ __('clinic.patients_title') }}</a>
                    <a href="{{ route('clinic.reminders.index') }}" @if (request()->routeIs('clinic.reminders.index')) aria-current="page" @endif>{{ __('clinic.reminders_title') }}</a>
                </div>
            @endif
        </nav>
        <span class="spacer"></span>
        <div class="app-header-utilities">
            @if (auth()->user()?->role === 'owner')
                <a href="{{ route('summary.index') }}" @if (request()->routeIs('summary.index')) aria-current="page" @endif>{{ __('summary.title') }}</a>
                <a href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.edit')) aria-current="page" @endif>{{ __('settings.title') }}</a>
            @endif
            <a href="{{ route('account.password.edit') }}" @if (request()->routeIs('account.password.edit')) aria-current="page" @endif>{{ __('settings.change_password') }}</a>
            <a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}" lang="{{ app()->getLocale() === 'mr' ? 'en' : 'mr' }}" aria-label="{{ app()->getLocale() === 'mr' ? 'Switch language to English' : 'Switch language to Marathi' }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="btn link" style="color:inherit">{{ __('messages.logout') }}</button></form>
        </div>
    </div>
</header>
<main id="main-content" tabindex="-1" class="wrap">
    @include('layouts._flash')
    @yield('content')
</main>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
})();
</script>
</body>
</html>
