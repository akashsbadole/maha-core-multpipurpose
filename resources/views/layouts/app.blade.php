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
<nav class="nav no-print">
    <span class="brand">{{ $tenant->name ?? config('app.name') }}</span>
    <a href="{{ route('dashboard') }}">{{ __('messages.nav_dashboard') }}</a>
    <a href="{{ route('parties.index') }}">{{ __('messages.nav_parties') }}</a>
    <a href="{{ route('invoices.index') }}">{{ __('messages.nav_invoices') }}</a>
    <a href="{{ route('reminders.index') }}">{{ __('messages.nav_reminders') }}</a>
    @if (($tenant->business_type ?? null) === 'society')
        <a href="{{ route('society.flats.index') }}">{{ __('society.flats_title') }}</a>
        <a href="{{ route('society.charges.index') }}">{{ __('society.charges_title') }}</a>
        <a href="{{ route('society.billing.index') }}">{{ __('society.billing_title') }}</a>
        <a href="{{ route('society.complaints.index') }}">{{ __('society.complaints_title') }}</a>
        <a href="{{ route('society.notices.index') }}">{{ __('society.notices_title') }}</a>
    @endif
    @if (($tenant->business_type ?? null) === 'pharmacy')
        <a href="{{ route('pharmacy.sale.create') }}"><strong>{{ __('pharmacy.nav_sale') }}</strong></a>
        <a href="{{ route('pharmacy.products.index') }}">{{ __('pharmacy.products_title') }}</a>
        <a href="{{ route('pharmacy.stock.index') }}">{{ __('pharmacy.stock_title') }}</a>
        <a href="{{ route('pharmacy.alerts.index') }}">{{ __('pharmacy.alerts_title') }}</a>
        <a href="{{ route('pharmacy.refills.index') }}">{{ __('pharmacy.refills_title') }}</a>
    @endif
    @if (($tenant->business_type ?? null) === 'retail')
        <a href="{{ route('retail.bill.create') }}"><strong>{{ __('retail.nav_bill') }}</strong></a>
        <a href="{{ route('retail.items.index') }}">{{ __('retail.items_title') }}</a>
        <a href="{{ route('retail.collections.index') }}">{{ __('retail.collections_title') }}</a>
    @endif
    @if (($tenant->business_type ?? null) === 'clinic')
        <a href="{{ route('clinic.today') }}"><strong>{{ __('clinic.nav_today') }}</strong></a>
        <a href="{{ route('clinic.patients.index') }}">{{ __('clinic.patients_title') }}</a>
        <a href="{{ route('clinic.reminders.index') }}">{{ __('clinic.reminders_title') }}</a>
    @endif
    <span class="spacer"></span>
    @if (auth()->user()?->role === 'owner')
        <a href="{{ route('summary.index') }}">{{ __('summary.title') }}</a>
        <a href="{{ route('settings.edit') }}">{{ __('settings.title') }}</a>
    @endif
    <a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="btn link" style="color:inherit">{{ __('messages.logout') }}</button></form>
</nav>
<main class="wrap">
    @include('layouts._flash')
    @yield('content')
</main>
</body>
</html>
