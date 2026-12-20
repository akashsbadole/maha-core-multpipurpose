<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    @php $cssV = @filemtime(public_path('css/app.css')) ?: 1; $lpV = @filemtime(public_path('css/landing.css')) ?: 1; @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@php
    $locale = app()->getLocale();
    $panelLang = $locale === 'en' ? 'mr' : $locale;
@endphp
@include('partials.calculator-header')
<div class="guest guest-page">
    <div class="guest-shell">
        <aside class="guest-panel" aria-label="{{ config('app.name') }}">
            <a href="{{ route('home') }}" class="guest-brand"><span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) config('app.name')), 0, 1)) }}</span>{{ config('app.name') }}</a>
            <p class="guest-panel-title">{{ __('messages.guest_tagline') }}</p>
            <p class="guest-panel-mr" lang="{{ $panelLang }}">{{ __('messages.guest_tagline_sub') }}</p>
            <ul class="guest-ledger" aria-hidden="true">
                <li><span>INV/2026-27/0001</span><span class="gross">₹1,071 &middot; {{ __('messages.badge_paid') }}</span></li>
                <li><span lang="{{ $panelLang }}">{{ __('messages.guest_udhari') }}</span><span class="gross">₹6,200</span></li>
                <li><span lang="{{ $panelLang }}">{{ __('messages.guest_today') }}</span><span class="gross">₹18,450</span></li>
            </ul>
        </aside>
        <div class="guest-main">
            @include('layouts._flash')
            <main id="main-content" tabindex="-1"><div class="card">@yield('content')</div></main>
        </div>
    </div>
</div>
@include('partials.calculator-footer')

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
    (function () {
        var summary = document.getElementById('error-summary');
        if (summary) { summary.focus(); }
    })();
</script>
@include('partials.cookie-consent')
</body>
</html>
