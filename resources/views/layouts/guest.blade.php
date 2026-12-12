<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @php $cssV = @filemtime(public_path('css/app.css')) ?: 1; @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
</head>
<body>
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@php
    $locale = app()->getLocale();
    $nextLocale = ['en' => 'mr', 'mr' => 'hi', 'hi' => 'en'][$locale] ?? 'mr';
    $panelLang = $locale === 'en' ? 'mr' : $locale;
@endphp
<div class="guest guest-page">
    <header class="guest-site-header" aria-label="{{ config('app.name') }}">
        <div class="guest-site-header-inner">
            <a href="{{ route('home') }}" class="guest-site-brand"><span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) config('app.name')), 0, 1)) }}</span>{{ config('app.name') }}</a>
            <nav class="guest-site-nav" aria-label="{{ __('messages.nav_footer') }}">
                <a href="{{ route('home') }}">{{ __('messages.nav_dashboard') === 'Dashboard' ? 'Home' : (__('messages.nav_dashboard') === 'डॅशबोर्ड' ? 'होम' : (__('messages.nav_dashboard') === 'डैशबोर्ड' ? 'होम' : __('messages.nav_dashboard'))) }}</a>
                <a href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>{{ __('messages.login') }}</a>
                <a href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>{{ __('messages.register') }}</a>
                <a href="{{ route('lang.switch', $nextLocale) }}" lang="{{ $nextLocale }}" aria-label="{{ __('messages.switch_to_' . $nextLocale) }}">{{ __('messages.language_' . $nextLocale) }}</a>
            </nav>
        </div>
    </header>
    <div class="guest-shell">
        <aside class="guest-panel" aria-label="{{ config('app.name') }}">
            <a href="{{ route('home') }}" class="guest-brand"><span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) config('app.name')), 0, 1)) }}</span>{{ config('app.name') }}</a>
            <p class="guest-panel-title">{{ __('messages.guest_tagline') }}</p>
            <p class="guest-panel-mr" lang="{{ $panelLang }}">{{ __('messages.guest_tagline_sub') }}</p>
            <ul class="guest-ledger" aria-hidden="true">
                <li><span>INV/2026-27/0001</span><span class="gross">₹1,071 · {{ __('messages.badge_paid') }}</span></li>
                <li><span lang="{{ $panelLang }}">{{ __('messages.guest_udhari') }}</span><span class="gross">₹6,200</span></li>
                <li><span lang="{{ $panelLang }}">{{ __('messages.guest_today') }}</span><span class="gross">₹18,450</span></li>
            </ul>
        </aside>
        <div class="guest-main">
            @include('layouts._flash')
            <main id="main-content" tabindex="-1"><div class="card">@yield('content')</div></main>
        </div>
    </div>
    <footer class="guest-site-footer" aria-label="{{ __('messages.nav_footer') }}">
        <div class="guest-site-footer-inner">
            <span>{{ __('landing.footer_made_prefix') }} <span lang="mr">{{ __('landing.footer_made_mr') }}</span> {{ __('landing.footer_made_suffix') }}</span>
            <span>{{ __('landing.copyright', ['year' => date('Y'), 'name' => config('app.name')]) }}</span>
        </div>
    </footer>
</div>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
})();
</script>
</body>
</html>
