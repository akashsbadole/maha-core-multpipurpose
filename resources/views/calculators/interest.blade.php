<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.interest_meta_description') }}">
    <title>{{ __('calculators.interest_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/interest">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.interest_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.interest_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/interest">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.interest_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.interest_meta_description') }}">
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "WebApplication",
        "name": "{{ config('app.name') }}",
        "author": {
            "@@type": "Organization",
            "name": "Appixen",
            "url": "https://appixen.com"
        },
        "publisher": {
            "@@type": "Organization",
            "name": "Appixen",
            "url": "https://appixen.com"
        }
    }
    </script>
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>

<header class="lp-header" x-data="{ open: false }">
    <div class="lp-container lp-header-inner">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ __('landing.home_aria', ['name' => config('app.name')]) }}">
            <span class="lp-brand-mark" aria-hidden="true">M</span>
            <span>{{ config('app.name') }}</span>
        </a>
        <nav class="lp-nav-links" aria-label="{{ __('messages.primary_nav') }}">
            <a href="#">{{ __('calculators.nav_calculators') }}</a>
        </nav>
        <div class="lp-header-actions">
            <span class="lp-lang" aria-label="{{ __('messages.language') }}">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ app()->getLocale() === 'mr' ? 'lp-lang-active' : '' }}">{{ __('messages.language_marathi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" class="{{ app()->getLocale() === 'hi' ? 'lp-lang-active' : '' }}">{{ __('messages.language_hindi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'lp-lang-active' : '' }}">{{ __('messages.language_english') }}</a>
            </span>
            @guest
                <a class="btn lp-btn lp-btn-ghost" href="{{ route('login') }}">{{ __('landing.login') }}</a>
                <a class="btn lp-btn lp-btn-primary" href="{{ route('register') }}">{{ __('landing.register') }}</a>
            @endauth
            <button type="button" class="lp-menu-btn" @click="open = !open" :aria-expanded="open.toString()" aria-controls="lp-mobile-nav" aria-label="{{ __('messages.menu') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
</header>

<main id="main-content" tabindex="-1">
    <div class="lp-container">
        <section class="lp-section">
            <h1>{{ __('calculators.interest_title') }}</h1>
            <p>{{ __('calculators.interest_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.interest') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_type') }}</label>
                            <select name="calculator" id="calc-type">
                                <option value="simple" {{ $calculator === 'simple' ? 'selected' : '' }}>{{ __('calculators.interest_simple') }}</option>
                                <option value="compound" {{ $calculator === 'compound' ? 'selected' : '' }}>{{ __('calculators.interest_compound') }}</option>
                                <option value="fd" {{ $calculator === 'fd' ? 'selected' : '' }}>{{ __('calculators.interest_fd') }}</option>
                                <option value="rd" {{ $calculator === 'rd' ? 'selected' : '' }}>{{ __('calculators.interest_rd') }}</option>
                            </select>
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.emi_principal') }}</label>
                            <input type="number" name="principal" step="0.01" min="0" required value="{{ old('principal', $principal ?? '') }}" placeholder="{{ __('calculators.emi_principal_placeholder') }}">
                        </div>
                        <div class="lp-calc-row" id="rd-deposit-row" style="{{ $calculator === 'rd' ? '' : 'display:none' }}">
                            <label>{{ __('calculators.rd_deposit') }}</label>
                            <input type="number" name="deposit" step="0.01" min="0" value="{{ old('deposit', $deposit ?? '') }}" placeholder="{{ __('calculators.rd_deposit_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" required value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.interest_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_years') }}</label>
                            <input type="number" name="years" step="0.01" min="0" value="{{ old('years', $years ?? '') }}" placeholder="{{ __('calculators.interest_years_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_months') }}</label>
                            <input type="number" name="months" step="1" min="0" value="{{ old('months', $months ?? '') }}" placeholder="{{ __('calculators.interest_months_placeholder') }}">
                        </div>
                        <div class="lp-calc-row lp-calc-row--submit">
                            <button type="button" class="btn lp-btn lp-btn-primary" onclick="this.form.submit()">{{ __('calculators.calculate') }}</button>
                        </div>
                    </form>

                    @if ($error)
                        <div class="lp-error">{{ $error }}</div>
                    @endif

                    @if ($result)
                        <div class="lp-calc-result">
                            <h2>{{ __('calculators.results') }}</h2>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.principal_amount') }}</span>
                                <span class="lp-result-value">{{ $result['principal_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.interest_earned') }}</span>
                                <span class="lp-result-value">{{ $result['interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ $calculator === 'rd' ? __('calculators.rd_maturity_value') : __('calculators.total_amount') }}</span>
                                <span class="lp-result-value">{{ $result['total_inr'] }}</span>
                            </div>
                            @if (isset($result['maturity_inr']))
                                <div class="lp-result-card">
                                    <span class="lp-result-label">{{ __('calculators.fd_maturity_value') }}</span>
                                    <span class="lp-result-value">{{ $result['maturity_inr'] }}</span>
                                </div>
                            @endif
                            @if (isset($result['deposit_inr']))
                                <div class="lp-result-card">
                                    <span class="lp-result-label">{{ __('calculators.rd_total_deposit') }}</span>
                                    <span class="lp-result-value">{{ $result['deposit_inr'] }}</span>
                                </div>
                            @endif
                            <p class="lp-calc-note">{{ __('calculators.interest_note') }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="interestBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const interestCtx = document.getElementById('interestBreakdownChart').getContext('2d');
                            new Chart(interestCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_principal')), @json(__('calculators.chart_interest')), @json(__('calculators.chart_total'))],
                                    datasets: [{
                                        data: [{{ (float) $principal }}, {{ $result['interest_paise'] / 100 }}, {{ ($result['total_amount_paise'] ?? $result['maturity_paise']) / 100 }}],
                                        backgroundColor: ['#4f46e5', '#06b6d4', '#d92d20'],
                                        borderWidth: 0
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: { position: 'bottom' },
                                        tooltip: { callbacks: { label: ctx => '₹' + ctx.parsed.toLocaleString('en-IN') } }
                                    }
                                }
                            });
                        </script>
                    @endif
                </div>
            </div>
        </section>
    </div>
</main>

<footer class="lp-footer">
    <div class="lp-container">
        <div class="lp-footer-inner">
            <div>
                <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ __('landing.home_aria', ['name' => config('app.name')]) }}">
                    <span class="lp-brand-mark" aria-hidden="true">M</span>
                    <span>{{ config('app.name') }}</span>
                </a>
                <p class="lp-footer-tag">{{ __('landing.footer_tag') }}</p>
            </div>
        </div>
        <div class="lp-footer-bottom">
            <span>{{ __('landing.copyright', ['year' => date('Y'), 'name' => config('app.name')]) }}</span>
            <span class="lp-footer-brand">{{ __('messages.powered_by') }} <strong>appixen.com</strong> · {{ __('messages.free_trial_cta') }}</span>
        </div>
    </div>
</footer>

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
    document.getElementById('calc-type')?.addEventListener('change', function () {
        const row = document.getElementById('rd-deposit-row');
        if (row) row.style.display = this.value === 'rd' ? '' : 'none';
    });
</script>
@include('partials.cookie-consent')
</body>
</html>
