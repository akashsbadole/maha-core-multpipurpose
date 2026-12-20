<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.epf_meta_description') }}">
    <title>{{ __('calculators.epf_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/epf">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.epf_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.epf_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/epf">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.epf_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.epf_meta_description') }}">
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
            <h1>{{ __('calculators.epf_title') }}</h1>
            <p>{{ __('calculators.epf_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.epf') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.epf_monthly_basic') }}</label>
                            <input type="number" name="monthly_basic" step="0.01" min="0" required value="{{ old('monthly_basic', $monthly_basic ?? '') }}" placeholder="{{ __('calculators.epf_monthly_basic_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.interest_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.interest_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.epf_years') }}</label>
                            <input type="number" name="years" step="1" min="1" value="{{ old('years', $years ?? '') }}" placeholder="{{ __('calculators.epf_years_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.employee_contribution') }}</span>
                                <span class="lp-result-value">{{ \App\Support\Money::inr($result['employee_contribution_paise']) }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.employer_contribution') }}</span>
                                <span class="lp-result-value">{{ \App\Support\Money::inr($result['employer_contribution_paise']) }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.interest_earned') }}</span>
                                <span class="lp-result-value">{{ $result['interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.epf_maturity_value') }}</span>
                                <span class="lp-result-value">{{ $result['maturity_inr'] }}</span>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="epfBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const epfCtx = document.getElementById('epfBreakdownChart').getContext('2d');
                            new Chart(epfCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_employee')), @json(__('calculators.chart_employer')), @json(__('calculators.chart_interest')), @json(__('calculators.chart_maturity'))],
                                    datasets: [{
                                        data: [{{ $result['employee_contribution_paise'] / 100 }}, {{ $result['employer_contribution_paise'] / 100 }}, {{ $result['interest_paise'] / 100 }}, {{ $result['maturity_paise'] / 100 }}],
                                        backgroundColor: ['#4f46e5', '#06b6d4', '#d92d20', '#10b981'],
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
                <h3>{{ __('calculators.epf_info_title') }}</h3>
                <p>{{ __('calculators.epf_info_1') }}</p>
                <p>{{ __('calculators.epf_info_2') }}</p>
                <p>{{ __('calculators.epf_info_3') }}</p>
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
