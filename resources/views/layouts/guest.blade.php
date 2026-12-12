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
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="guest">
    <div class="guest-shell">
        <aside class="guest-panel" aria-label="{{ config('app.name') }}">
            <a href="{{ route('home') }}" class="guest-brand"><span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) config('app.name')), 0, 1)) }}</span>{{ config('app.name') }}</a>
            <p class="guest-panel-title">GST billing, udhari khata &amp; WhatsApp reminders</p>
            <p class="guest-panel-mr" lang="mr">जीएसटी बिल, उधारी खाते आणि WhatsApp आठवण — मराठीत सोपं.</p>
            <ul class="guest-ledger" aria-hidden="true">
                <li><span>INV/2026-27/0001</span><span class="gross">₹1,071 · Paid</span></li>
                <li><span lang="mr">उधारी वसुली</span><span class="gross">₹6,200</span></li>
                <li><span lang="mr">आजची विक्री</span><span class="gross">₹18,450</span></li>
            </ul>
        </aside>
        <div class="guest-main">
            <p class="guest-top"><a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}" lang="{{ app()->getLocale() === 'mr' ? 'en' : 'mr' }}" aria-label="{{ app()->getLocale() === 'mr' ? 'Switch language to English' : 'Switch language to Marathi' }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a></p>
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
