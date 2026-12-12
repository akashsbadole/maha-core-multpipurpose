<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
</head>
<body>
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@php
    $brandName = $tenant->name ?? config('app.name');
    $locale = app()->getLocale();
    $nextLocale = ['en' => 'mr', 'mr' => 'hi', 'hi' => 'en'][$locale] ?? 'mr';
@endphp
<div class="app-shell" x-data="{ side: false }">
    <aside class="app-sidebar" :class="side && 'is-open'">
        <span class="brand-block">
            <span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $brandName), 0, 1)) }}</span>
            <span class="brand-stack">
                <span class="brand">{{ $brandName }}</span>
                @if (($tenant->business_type ?? null))
                    <span class="brand-sub">{{ __('messages.type_' . $tenant->business_type) }}</span>
                @endif
            </span>
        </span>

        <nav class="app-side-nav" aria-label="{{ __('messages.primary_nav') }}">
            <a class="app-side-link" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>{{ __('messages.nav_dashboard') }}</span>
            </a>
            <a class="app-side-link" href="{{ route('parties.index') }}" @if (request()->routeIs('parties.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('messages.nav_parties') }}</span>
            </a>
            <a class="app-side-link" href="{{ route('invoices.index') }}" @if (request()->routeIs('invoices.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/></svg>
                <span>{{ __('messages.nav_invoices') }}</span>
            </a>
            <a class="app-side-link" href="{{ route('reminders.index') }}" @if (request()->routeIs('reminders.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                <span>{{ __('messages.nav_reminders') }}</span>
            </a>

            @if (($tenant->business_type ?? null) === 'society')
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('society.flats.index') }}" @if (request()->routeIs('society.flats.index')) aria-current="page" @endif>{{ __('society.flats_title') }}</a>
                <a class="app-side-link" href="{{ route('society.charges.index') }}" @if (request()->routeIs('society.charges.index')) aria-current="page" @endif>{{ __('society.charges_title') }}</a>
                <a class="app-side-link" href="{{ route('society.billing.index') }}" @if (request()->routeIs('society.billing.index')) aria-current="page" @endif>{{ __('society.billing_title') }}</a>
                <a class="app-side-link" href="{{ route('society.complaints.index') }}" @if (request()->routeIs('society.complaints.index')) aria-current="page" @endif>{{ __('society.complaints_title') }}</a>
                <a class="app-side-link" href="{{ route('society.notices.index') }}" @if (request()->routeIs('society.notices.index')) aria-current="page" @endif>{{ __('society.notices_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'pharmacy')
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('pharmacy.sale.create') }}" @if (request()->routeIs('pharmacy.sale.create')) aria-current="page" @endif><strong>{{ __('pharmacy.nav_sale') }}</strong></a>
                <a class="app-side-link" href="{{ route('pharmacy.sales.index') }}" @if (request()->routeIs('pharmacy.sales.index')) aria-current="page" @endif>{{ __('pharmacy.sales_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.products.index') }}" @if (request()->routeIs('pharmacy.products.index')) aria-current="page" @endif>{{ __('pharmacy.products_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.stock.index') }}" @if (request()->routeIs('pharmacy.stock.index')) aria-current="page" @endif>{{ __('pharmacy.stock_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.alerts.index') }}" @if (request()->routeIs('pharmacy.alerts.index')) aria-current="page" @endif>{{ __('pharmacy.alerts_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.refills.index') }}" @if (request()->routeIs('pharmacy.refills.index')) aria-current="page" @endif>{{ __('pharmacy.refills_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'retail')
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('retail.bill.create') }}" @if (request()->routeIs('retail.bill.create')) aria-current="page" @endif><strong>{{ __('retail.nav_bill') }}</strong></a>
                <a class="app-side-link" href="{{ route('retail.bills.index') }}" @if (request()->routeIs('retail.bills.index')) aria-current="page" @endif>{{ __('retail.bills_title') }}</a>
                <a class="app-side-link" href="{{ route('retail.items.index') }}" @if (request()->routeIs('retail.items.index')) aria-current="page" @endif>{{ __('retail.items_title') }}</a>
                <a class="app-side-link" href="{{ route('retail.collections.index') }}" @if (request()->routeIs('retail.collections.index')) aria-current="page" @endif>{{ __('retail.collections_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'clinic')
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('clinic.today') }}" @if (request()->routeIs('clinic.today')) aria-current="page" @endif><strong>{{ __('clinic.nav_today') }}</strong></a>
                <a class="app-side-link" href="{{ route('clinic.patients.index') }}" @if (request()->routeIs('clinic.patients.index')) aria-current="page" @endif>{{ __('clinic.patients_title') }}</a>
                <a class="app-side-link" href="{{ route('clinic.reminders.index') }}" @if (request()->routeIs('clinic.reminders.index')) aria-current="page" @endif>{{ __('clinic.reminders_title') }}</a>
            @endif
        </nav>

        <div class="app-side-foot">
            <div class="app-user-chip">
                <span class="brand-mark brand-mark--sm" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) (auth()->user()?->name ?? $brandName)), 0, 1)) }}</span>
                <span class="app-user-meta">
                    <span class="app-user-name">{{ auth()->user()?->name }}</span>
                    <span class="app-user-sub">{{ $brandName }}</span>
                </span>
            </div>
            @if (auth()->user()?->role === 'owner')
                <a class="app-side-link" href="{{ route('summary.index') }}" @if (request()->routeIs('summary.index')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                    <span>{{ __('summary.title') }}</span>
                </a>
                <a class="app-side-link" href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.edit')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <span>{{ __('settings.title') }}</span>
                </a>
            @endif
            <a class="app-side-link" href="{{ route('account.password.edit') }}" @if (request()->routeIs('account.password.edit')) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>{{ __('settings.change_password') }}</span>
            </a>
            <a class="app-side-link" href="{{ route('lang.switch', $nextLocale) }}" lang="{{ $nextLocale }}" aria-label="{{ __('messages.switch_to_' . $nextLocale) }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>
                <span>{{ __('messages.language_' . $nextLocale) }}</span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button type="submit" class="app-logout-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
                    <span>{{ __('messages.logout') }}</span>
                </button>
            </form>
        </div>
    </aside>
    <div class="app-scrim" x-show="side" x-cloak @click="side = false" aria-hidden="true"></div>

    <div class="app-main-col">
        <header class="app-topbar no-print">
            <button type="button" class="app-menu-btn" @click="side = true" aria-label="{{ __('messages.menu') }}" aria-haspopup="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <span class="app-topbar-brand"><span class="brand-mark brand-mark--sm" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $brandName), 0, 1)) }}</span>{{ $brandName }}</span>
            <span class="app-topbar-tenant">{{ $brandName }}</span>
            <span class="spacer"></span>
            <span class="app-topbar-user">{{ auth()->user()?->name }}</span>
        </header>
        <main id="main-content" tabindex="-1" class="wrap app-main">
            @include('layouts._flash')
            @yield('content')
        </main>
    </div>
</div>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
})();
</script>
<script defer src="{{ asset('js/alpine.min.js') }}?v={{ $jsV }}"></script>
</body>
</html>
