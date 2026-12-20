<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('calculators.credit_card_repayment_meta_description') }}">
    <title>{{ __('calculators.credit_card_repayment_title') }} — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/credit-card-repayment">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ __('calculators.credit_card_repayment_title') }} — {{ config('app.name') }}">
    <meta property="og:description" content="{{ __('calculators.credit_card_repayment_meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}/calculators/credit-card-repayment">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ __('calculators.credit_card_repayment_title') }} — {{ config('app.name') }}">
    <meta name="twitter:description" content="{{ __('calculators.credit_card_repayment_meta_description') }}">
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
            <h1>{{ __('calculators.credit_card_repayment_title') }}</h1>
            <p>{{ __('calculators.credit_card_repayment_sub') }}</p>

            <div class="lp-calc-layout">
                <div class="lp-calc-left">
                    <form method="get" action="{{ route('calculators.credit-card-repayment') }}" class="lp-calc-form">
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.credit_card_outstanding') }}</label>
                            <input type="number" name="outstanding" step="0.01" min="0" required value="{{ old('outstanding', $outstanding ?? '') }}" placeholder="{{ __('calculators.credit_card_outstanding_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.credit_card_rate') }}</label>
                            <input type="number" name="rate" step="0.01" min="0" required value="{{ old('rate', $rate ?? '') }}" placeholder="{{ __('calculators.credit_card_rate_placeholder') }}">
                        </div>
                        <div class="lp-calc-row">
                            <label>{{ __('calculators.credit_card_monthly_payment') }}</label>
                            <input type="number" name="monthly_payment" step="0.01" min="0" required value="{{ old('monthly_payment', $monthly_payment ?? '') }}" placeholder="{{ __('calculators.credit_card_monthly_payment_placeholder') }}">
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
                                <span class="lp-result-label">{{ __('calculators.credit_card_months_to_pay_off') }}</span>
                                <span class="lp-result-value">{{ $result['months_to_pay_off'] }} {{ __('calculators.months') }} ({{ $result['years_to_pay_off'] }} {{ __('calculators.years') }})</span>
                            </div>
                            <div class="lp-result-card">
                                <span class="lp-result-label">{{ __('calculators.credit_card_total_interest') }}</span>
                                <span class="lp-result-value">{{ $result['total_interest_inr'] }}</span>
                            </div>
                            <div class="lp-result-card lp-result-card--total">
                                <span class="lp-result-label">{{ __('calculators.credit_card_total_paid') }}</span>
                                <span class="lp-result-value">{{ $result['total_paid_inr'] }}</span>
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
                                    <canvas id="creditCardBreakdownChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <script>
                            const ccCtx = document.getElementById('creditCardBreakdownChart').getContext('2d');
                            new Chart(ccCtx, {
                                type: 'doughnut',
                                data: {
                                    labels: [@json(__('calculators.chart_outstanding')), @json(__('calculators.chart_interest_paid')), @json(__('calculators.chart_total_paid'))],
                                    datasets: [{
                                        data: [{{
                                            ((int) $result['total_paid_paise'] - (int) $result['total_interest_paise']) / 100
                                        }}, {{
                                            (int) $result['total_interest_paise'] / 100
                                        }}, {{
                                            (int) $result['total_paid_paise'] / 100
                                        }}],
                                        backgroundColor: ['#4f46e5', '#d92d20', '#10b981'],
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
                <h3>{{ __('calculators.credit_card_repayment_info_title') }}</h3>
                <p>{{ __('calculators.credit_card_repayment_info_1') }}</p>
                <p>{{ __('calculators.credit_card_repayment_info_2') }}</p>
                <p>{{ __('calculators.credit_card_repayment_info_3') }}</p>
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
