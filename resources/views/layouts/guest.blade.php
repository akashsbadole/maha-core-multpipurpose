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
<div class="guest">
    <p class="guest-top"><a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}" lang="{{ app()->getLocale() === 'mr' ? 'en' : 'mr' }}" aria-label="{{ app()->getLocale() === 'mr' ? 'Switch language to English' : 'Switch language to Marathi' }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a></p>
    <a href="/" class="guest-brand"><span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) config('app.name')), 0, 1)) }}</span>{{ config('app.name') }}</a>
    @include('layouts._flash')
    <main id="main-content" tabindex="-1"><div class="card">@yield('content')</div></main>
</div>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
})();
</script>
</body>
</html>
