<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.step_up_sip_meta_description') }}">
    <title>{{ __('calculators.step_up_sip_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/step-up-sip">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.step_up_sip_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.step_up_sip_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/step-up-sip">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.step_up_sip_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.step_up_sip_meta_description') }}">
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
            <h1>{{ __('calculators.step_up_sip_title') }}</h1>
            <p>{{ __('calculators.step_up_sip_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.step-up-sip') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.sip_monthly_investment') }}</label>
                            <input type="number" name="monthly_investment" step="0.01" min="0" required value="{{ old('monthly_investment', $monthly_investment ?? '') }}" placeholder="{{ __('calculators.sip_monthly_investment_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" required value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.interest_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.step_up_rate') }}</label>
                            <input type="number" name="step_up_rate" step="0.01" min="0" required value="{{ old('step_up_rate', $step_up_rate ?? '') }}" placeholder="{{ __('calculators.step_up_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.sip_years') }}</label>
                            <input type="number" name="years" step="1" min="1" required value="{{ old('years', $years ?? '') }}" placeholder="{{ __('calculators.sip_years_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.sip_monthly_investment') }}</span>
                                <span class="lp-result-value">{{ $result['monthly_investment_inr'] ?? \App\Support\Money::inr(\App\Support\Money::toPaise($monthly_investment)) }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.sip_total_invested') }}</span>
                                <span class="lp-result-value">{{ $result['total_invested_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.interest_earned') }}</span>
                                <span class="lp-result-value">{{ $result['interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.step_up_maturity_value') }}</span>
                                <span class="lp-result-value">{{ $result['maturity_inr'] }}</span>
                            </div>
                            <p class="lp-calc-note">{{ __('calculators.step_up_sip_note') }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="stepupSipBreakdownChart"></canvas>
                                </div>
                                <div class="lp-chart-card">
                                    <canvas id="stepupSipYearlyChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const stepupCtx = document.getElementById('stepupSipBreakdownChart').getContext('2d');
                            new Chart(stepupCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_invested')), @json(__('calculators.chart_interest')), @json(__('calculators.chart_maturity'))],
                                    datasets: [{
                                        data: [{{ $result['total_invested_paise'] / 100 }}, {{ $result['interest_paise'] / 100 }}, {{ $result['maturity_paise'] / 100 }}],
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

                            const yearlyLabels = @json($result['yearly_breakdown'] ?? []);
                            const yearlyCtx = document.getElementById('stepupSipYearlyChart').getContext('2d');
                            new Chart(yearlyCtx, {
                                type: 'bar',
                                data: {
                                    labels: yearlyLabels.map(y => 'Year ' + y.year),
                                    datasets: [{
                                        label: @json(__('calculators.chart_invested')),
                                        data: yearlyLabels.map(y => parseFloat(y.invested_inr.replace(/[^0-9.-]+/g,''))),
                                        backgroundColor: '#4f46e5',
                                        borderWidth: 0
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: { legend: { display: false } },
                                    scales: { y: { beginAtZero: true, ticks: { callback: v => '₹' + v.toLocaleString('en-IN') } } }
                                }
                            });
                        </script>
                    @endif
                </div>
            </div>

            <div class="lp-calc-info">
                <h3>{{ __('calculators.step_up_sip_info_title') }}</h3>
                <p>{{ __('calculators.step_up_sip_info_1') }}</p>
                <p>{{ __('calculators.step_up_sip_info_2') }}</p>
                <p>{{ __('calculators.step_up_sip_info_3') }}</p>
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
