<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.' . $config['meta_description']) }}">
    <title>{{ __('calculators.' . $config['title']) }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/loan/{{ $type }}">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.' . $config['title']) }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.' . $config['meta_description']) }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/loan/{{ $type }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.' . $config['title']) }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.' . $config['meta_description']) }}">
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
            <h1>{{ __('calculators.' . $config['title']) }}</h1>
            <p>{{ __('calculators.' . $config['sub']) }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.loan', ['type' => $type]) }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.' . $config['principal_label']) }}</label>
                            <input type="number" name="principal" step="0.01" min="0" required value="{{ old('principal', $principal ?? '') }}" placeholder="{{ __('calculators.' . $config['principal_placeholder']) }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.emi_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" required value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.emi_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.emi_months') }}</label>
                            <input type="number" name="months" step="1" min="1" required value="{{ old('months', $months ?? '') }}" placeholder="{{ __('calculators.emi_months_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.emi_monthly') }}</span>
                                <span class="lp-result-value">{{ $result['emi_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.emi_total_interest') }}</span>
                                <span class="lp-result-value">{{ $result['total_interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.emi_total_amount') }}</span>
                                <span class="lp-result-value">{{ $result['total_amount_inr'] }}</span>
                            </div>
                            <p class="lp-calc-note">{{ __('calculators.emi_note', ['principal' => $result['principal_inr'], 'rate' => $rate, 'months' => $months]) }}</p>
                        </div>
                    @endif
                </div>
                <div class="lp-calc-right">
                    @if ($result)
                        <div class="lp-chart-section">
                            <h3>{{ __('calculators.chart_breakdown') }}</h3>
                            <div class="lp-chart-grid">
                                <div class="lp-chart-card">
                                    <canvas id="loanBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const loanCtx = document.getElementById('loanBreakdownChart').getContext('2d');
                            new Chart(loanCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_principal')), @json(__('calculators.chart_interest')), @json(__('calculators.chart_total'))],
                                    datasets: [{
                                        data: [{{ (float) $principal }}, {{ $result['total_interest_paise'] / 100 }}, {{ $result['total_amount_paise'] / 100 }}],
                                        backgroundColor: ['#4f46e5', '#d92d20', '#06b6d4'],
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
                <h3>{{ __('calculators.loan_info_title') }}</h3>
                <p>{{ __('calculators.loan_info_1') }}</p>
                <p>{{ __('calculators.loan_info_2') }}</p>
                <p>{{ __('calculators.loan_info_3') }}</p>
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
