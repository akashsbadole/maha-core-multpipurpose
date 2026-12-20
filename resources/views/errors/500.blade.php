<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('errors.500_title') }} · {{ config('app.name') }}</title>
    @php $cssV = @filemtime(public_path('css/app.css')) ?: 1; $lpV = @filemtime(public_path('css/landing.css')) ?: 1; @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <meta name="robots" content="noindex">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>

@include('partials.calculator-header')

<main id="main-content" tabindex="-1" class="error-page">
    <div class="lp-container">
        <div class="error-card">
            <div class="error-code">500</div>
            <h1>{{ __('errors.500_title') }}</h1>
            <p>{{ __('errors.500_message') }}</p>
            <div class="error-actions">
                <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('home') }}">{{ __('errors.back_home') }}</a>
                <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('login') }}">{{ __('landing.login') }}</a>
                <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('register') }}">{{ __('landing.start_free') }}</a>
            </div>
        </div>
    </div>
</main>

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
