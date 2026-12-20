<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.gratuity_meta_description') }}">
    <title>{{ __('calculators.gratuity_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/gratuity">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.gratuity_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.gratuity_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/gratuity">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.gratuity_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.gratuity_meta_description') }}">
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
            <h1>{{ __('calculators.gratuity_title') }}</h1>
            <p>{{ __('calculators.gratuity_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.gratuity') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.gratuity_last_drawn_salary') }}</label>
                            <input type="number" name="last_drawn_salary" step="0.01" min="0" required value="{{ old('last_drawn_salary', $last_drawn_salary ?? '') }}" placeholder="{{ __('calculators.gratuity_last_drawn_salary_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.gratuity_years_of_service') }}</label>
                            <input type="number" name="years_of_service" step="0.01" min="0" required value="{{ old('years_of_service', $years_of_service ?? '') }}" placeholder="{{ __('calculators.gratuity_years_of_service_placeholder') }}">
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
                            @if ($result['eligible'])
                                <div class="lp-result-card lp-result-card--total">
                                    <span class="lp-result-label">{{ __('calculators.gratuity_amount') }}</span>
                                    <span class="lp-result-value">{{ $result['gratuity_inr'] }}</span>
                                </div>
                            @else
                                <div class="lp-result-card">
                                    <span class="lp-result-label">{{ __('calculators.gratuity_eligibility') }}</span>
                                    <span class="lp-result-value">{{ __('calculators.gratuity_not_eligible') }}</span>
                                </div>
                            @endif
                            <p class="lp-calc-note">{{ __('calculators.gratuity_note', ['years' => $result['years_of_service']]) }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="gratuityBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const gratCtx = document.getElementById('gratuityBreakdownChart').getContext('2d');
                            new Chart(gratCtx, {
                                type: 'bar',
                                data: {
                                    labels: [@json(__('calculators.chart_salary')), @json(__('calculators.chart_gratuity'))],
                                    datasets: [{
                                        data: [{{ (float) $last_drawn_salary }}, {{ $result['gratuity_paise'] / 100 }}],
                                        backgroundColor: ['#4f46e5', '#10b981'],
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
                <h3>{{ __('calculators.gratuity_info_title') }}</h3>
                <p>{{ __('calculators.gratuity_info_1') }}</p>
                <p>{{ __('calculators.gratuity_info_2') }}</p>
                <p>{{ __('calculators.gratuity_info_3') }}</p>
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
