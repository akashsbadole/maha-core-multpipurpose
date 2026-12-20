<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.income_tax_meta_description') }}">
    <title>{{ __('calculators.income_tax_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/income-tax">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.income_tax_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.income_tax_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/income-tax">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.income_tax_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.income_tax_meta_description') }}">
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
            <h1>{{ __('calculators.income_tax_title') }}</h1>
            <p>{{ __('calculators.income_tax_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.income-tax') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.income_tax_annual_income') }}</label>
                            <input type="number" name="annual_income" step="0.01" min="0" required value="{{ old('annual_income', $annual_income ?? '') }}" placeholder="{{ __('calculators.income_tax_annual_income_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.income_tax_annual_income') }}</span>
                                <span class="lp-result-value">{{ $result['income_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.income_tax_tax') }}</span>
                                <span class="lp-result-value">{{ $result['tax_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.income_tax_cess') }}</span>
                                <span class="lp-result-value">{{ $result['cess_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.income_tax_total') }}</span>
                                <span class="lp-result-value">{{ $result['total_inr'] }}</span>
                            </div>
                            <table class="lp-slab-table">
                                <thead>
                                    <tr>
                                        <th>{{ __('calculators.income_tax_slab_from') }}</th>
                                        <th>{{ __('calculators.income_tax_slab_to') }}</th>
                                        <th>{{ __('calculators.income_tax_slab_rate') }}</th>
                                        <th>{{ __('calculators.income_tax_slab_tax') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($result['slabs'] as $slab)
                                        <tr>
                                            <td>{{ $slab['from_inr'] }}</td>
                                            <td>{{ $slab['to_inr'] }}</td>
                                            <td>{{ $slab['rate'] }}%</td>
                                            <td>{{ $slab['tax_inr'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <p class="lp-calc-note">{{ __('calculators.income_tax_note') }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="incomeTaxBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const itCtx = document.getElementById('incomeTaxBreakdownChart').getContext('2d');
                            new Chart(itCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_net_income')), @json(__('calculators.chart_tax')), @json(__('calculators.chart_cess'))],
                                    datasets: [{
                                        data: [{{
                                            (float) $annual_income - ((int) $result['tax_paise'] / 100) - ((int) $result['cess_paise'] / 100)
                                        }}, {{
                                            (int) $result['tax_paise'] / 100
                                        }}, {{
                                            (int) $result['cess_paise'] / 100
                                        }}],
                                        backgroundColor: ['#10b981', '#d92d20', '#f59e0b'],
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
</script>
@include('partials.cookie-consent')
</body>
</html>
