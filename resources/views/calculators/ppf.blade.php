<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.ppf_meta_description') }}">
    <title>{{ __('calculators.ppf_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/ppf">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.ppf_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.ppf_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/ppf">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.ppf_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.ppf_meta_description') }}">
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

@include('partials.calculator-header')

<main id="main-content" tabindex="-1">
    <div class="lp-container">
        <section class="lp-section">
            <h1>{{ __('calculators.ppf_title') }}</h1>
            <p>{{ __('calculators.ppf_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.ppf') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.ppf_annual_contribution') }}</label>
                            <input type="number" name="annual_contribution" step="0.01" min="0" required value="{{ old('annual_contribution', $annual_contribution ?? '') }}" placeholder="{{ __('calculators.ppf_annual_contribution_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" required value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.interest_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.ppf_years') }}</label>
                            <input type="number" name="years" step="1" min="1" required value="{{ old('years', $years ?? '') }}" placeholder="{{ __('calculators.ppf_years_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.ppf_annual_contribution') }}</span>
                                <span class="lp-result-value">{{ $result['annual_contribution_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.ppf_total_contributed') }}</span>
                                <span class="lp-result-value">{{ $result['total_contributed_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.interest_earned') }}</span>
                                <span class="lp-result-value">{{ $result['interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.ppf_maturity_value') }}</span>
                                <span class="lp-result-value">{{ $result['maturity_inr'] }}</span>
                            </div>
                            <p class="lp-calc-note">{{ __('calculators.ppf_note') }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="ppfBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const ppfCtx = document.getElementById('ppfBreakdownChart').getContext('2d');
                            new Chart(ppfCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_contributed')), @json(__('calculators.chart_interest')), @json(__('calculators.chart_maturity'))],
                                    datasets: [{
                                        data: [{{ $result['total_contributed_paise'] / 100 }}, {{ $result['interest_paise'] / 100 }}, {{ $result['maturity_paise'] / 100 }}],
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

            <div class="lp-calc-info">
                <h3>{{ __('calculators.ppf_info_title') }}</h3>
                <p>{{ __('calculators.ppf_info_1') }}</p>
                <p>{{ __('calculators.ppf_info_2') }}</p>
                <p>{{ __('calculators.ppf_info_3') }}</p>
            </div>
        </section>
    </div>
</main>

@include('partials.calculator-footer')

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
</script>
@include('partials.cookie-consent')
</body>
</html>
