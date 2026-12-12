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
<div class="guest">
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
            <p class="guest-top"><a href="{{ route('lang.switch', $nextLocale) }}" lang="{{ $nextLocale }}" aria-label="{{ __('messages.switch_to_' . $nextLocale) }}">{{ __('messages.language_' . $nextLocale) }}</a></p>
            @include('layouts._flash')
            <main id="main-content" tabindex="-1"><div class="card">@yield('content')</div></main>
        </div>
    </div>
</div>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
})();
</script>
</body>
</html>
