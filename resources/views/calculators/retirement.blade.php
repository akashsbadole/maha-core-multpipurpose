<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.retirement_meta_description') }}">
    <title>{{ __('calculators.retirement_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/retirement">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.retirement_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.retirement_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/retirement">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.retirement_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.retirement_meta_description') }}">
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
            <h1>{{ __('calculators.retirement_title') }}</h1>
            <p>{{ __('calculators.retirement_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.retirement') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.retirement_monthly_expense') }}</label>
                            <input type="number" name="monthly_expense" step="0.01" min="0" required value="{{ old('monthly_expense', $monthly_expense ?? '') }}" placeholder="{{ __('calculators.retirement_monthly_expense_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.retirement_inflation_rate') }}</label>
                            <input type="number" name="inflation_rate" step="0.01" min="0" required value="{{ old('inflation_rate', $inflationRate ?? '') }}" placeholder="{{ __('calculators.retirement_inflation_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.retirement_post_return') }}</label>
                            <input type="number" name="post_retirement_return" step="0.01" min="0" required value="{{ old('post_retirement_return', $post_retirement_return ?? '') }}" placeholder="{{ __('calculators.retirement_post_return_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.retirement_years_to_retirement') }}</label>
                            <input type="number" name="years_to_retirement" step="1" min="0" required value="{{ old('years_to_retirement', $years_to_retirement ?? '') }}" placeholder="{{ __('calculators.retirement_years_to_retirement_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.retirement_post_retirement_years') }}</label>
                            <input type="number" name="post_retirement_years" step="1" min="1" required value="{{ old('post_retirement_years', $post_retirement_years ?? '') }}" placeholder="{{ __('calculators.retirement_post_retirement_years_placeholder') }}">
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
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.retirement_corpus_needed') }}</span>
                                <span class="lp-result-value">{{ $result['corpus_needed_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.retirement_future_monthly_expense') }}</span>
                                <span class="lp-result-value">{{ $result['future_monthly_expense_inr'] }}</span>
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
                                    <canvas id="retirementBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const retCtx = document.getElementById('retirementBreakdownChart').getContext('2d');
                            new Chart(retCtx, {
                                type: 'bar',
                                data: {
                                    labels: [@json(__('calculators.chart_corpus')), @json(__('calculators.chart_future_expense'))],
                                    datasets: [{
                                        data: [{{ $result['corpus_needed_paise'] / 100 }}, {{ (float) $monthly_expense * pow(1 + (float) $inflation_rate / 100, (int) $years_to_retirement) }}],
                                        backgroundColor: ['#4f46e5', '#06b6d4'],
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
                <h3>{{ __('calculators.retirement_info_title') }}</h3>
                <p>{{ __('calculators.retirement_info_1') }}</p>
                <p>{{ __('calculators.retirement_info_2') }}</p>
                <p>{{ __('calculators.retirement_info_3') }}</p>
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
