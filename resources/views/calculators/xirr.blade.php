<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.xirr_meta_description') }}">
    <title>{{ __('calculators.xirr_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/xirr">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.xirr_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.xirr_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/xirr">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.xirr_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.xirr_meta_description') }}">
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
            <h1>{{ __('calculators.xirr_title') }}</h1>
            <p>{{ __('calculators.xirr_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.xirr') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.xirr_cash_flows') }}</label>
                            <textarea name="cash_flows" rows="4" placeholder="{{ __('calculators.xirr_cash_flows_placeholder') }}">{{ old('cash_flows', $cash_flows ?? '') }}</textarea>
                            <p class="lp-calc-hint">{{ __('calculators.xirr_hint') }}</p>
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
                                <span class="lp-result-label">{{ __('calculators.xirr_result') }}</span>
                                <span class="lp-result-value">{{ $result['xirr_percent'] ?? 'N/A' }}%</span>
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
                                    <canvas id="xirrBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const xirrCtx = document.getElementById('xirrBreakdownChart').getContext('2d');
                            new Chart(xirrCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: ['XIRR {{ $result['xirr_percent'] ?? 0 }}%'],
                                    datasets: [{
                                        data: [{{ $result['xirr_percent'] ?? 0 }}, 100],
                                        backgroundColor: ['#4f46e5', '#eaecf0'],
                                        borderWidth: 0,
                                        cutout: '70%'
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: { callbacks: { label: ctx => ctx.parsed + '%' } }
                                    }
                                }
                            });
                        </script>
                    @endif
                </div>
            </div>

            <div class="lp-calc-info">
                <h3>{{ __('calculators.xirr_info_title') }}</h3>
                <p>{{ __('calculators.xirr_info_1') }}</p>
                <p>{{ __('calculators.xirr_info_2') }}</p>
                <p>{{ __('calculators.xirr_info_3') }}</p>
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
