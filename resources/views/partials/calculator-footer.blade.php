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

            <nav class="lp-footer-nav" aria-label="{{ __('landing.nav_footer') }}">
                <a href="{{ route('home') }}#features">{{ __('landing.nav_features') }}</a>
                <a href="{{ route('home') }}#modules">{{ __('landing.nav_modules') }}</a>
                <a href="{{ route('home') }}#how">{{ __('landing.nav_how') }}</a>
                <a href="{{ route('home') }}#faq">{{ __('landing.nav_faq') }}</a>
                <a href="{{ route('tools.invoice-generator') }}">Free Invoice</a>

                <div class="lp-footer-calc-row">
                    <span class="lp-footer-calc-heading">{{ __('landing.calculators') }}:</span>
                    <a href="{{ route('calculators.emi') }}">{{ __('calculators.emi_title') }}</a>
                    <a href="{{ route('calculators.gst') }}">{{ __('calculators.gst_title') }}</a>
                    <a href="{{ route('calculators.interest') }}">{{ __('calculators.interest_title') }}</a>
                    <a href="{{ route('calculators.sip') }}">{{ __('calculators.sip_title') }}</a>
                    <a href="{{ route('calculators.ppf') }}">{{ __('calculators.ppf_title') }}</a>
                    <a href="{{ route('calculators.income-tax') }}">{{ __('calculators.income_tax_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'gold-loan']) }}">{{ __('calculators.gold_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'home-loan']) }}">{{ __('calculators.home_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'car-loan']) }}">{{ __('calculators.car_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'personal-loan']) }}">{{ __('calculators.personal_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'business-loan']) }}">{{ __('calculators.business_loan_title') }}</a>
                    <a href="{{ route('calculators.step-up-sip') }}">{{ __('calculators.step_up_sip_title') }}</a>
                    <a href="{{ route('calculators.epf') }}">{{ __('calculators.epf_title') }}</a>
                    <a href="{{ route('calculators.nps') }}">{{ __('calculators.nps_title') }}</a>
                    <a href="{{ route('calculators.gratuity') }}">{{ __('calculators.gratuity_title') }}</a>
                    <a href="{{ route('calculators.retirement') }}">{{ __('calculators.retirement_title') }}</a>
                    <a href="{{ route('calculators.lumpsum') }}">{{ __('calculators.lumpsum_title') }}</a>
                    <a href="{{ route('calculators.cagr') }}">{{ __('calculators.cagr_title') }}</a>
                    <a href="{{ route('calculators.xirr') }}">{{ __('calculators.xirr_title') }}</a>
                    <a href="{{ route('calculators.credit-card-repayment') }}">{{ __('calculators.credit_card_repayment_title') }}</a>
                    <a href="{{ route('calculators.loan-prepayment') }}">{{ __('calculators.loan_prepayment_title') }}</a>
                    <a href="{{ route('calculators.take-home-salary') }}">{{ __('calculators.take_home_salary_title') }}</a>
                </div>

                @auth
                    <a href="{{ route('otp.request') }}">{{ __('landing.nav_otp') }}</a>
                @endauth
                @guest
                    <a href="{{ route('login') }}">{{ __('landing.login') }}</a>
                    <a href="{{ route('register') }}">{{ __('landing.register') }}</a>
                @endguest
                @auth
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}">{{ __('landing.admin_panel') }}</a>
                    @else
                        <a href="{{ route('dashboard') }}">{{ __('landing.dashboard') }}</a>
                    @endif
                @endauth
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" @if (($locale ?? app()->getLocale()) === 'mr') aria-current="true" @endif><span lang="mr">{{ __('messages.language_marathi') }}</span></a>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" @if (($locale ?? app()->getLocale()) === 'hi') aria-current="true" @endif>{{ __('messages.language_hindi') }}</a>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" @if (($locale ?? app()->getLocale()) === 'en') aria-current="true" @endif>{{ __('messages.language_english') }}</a>
            </nav>
        </div>

        <div class="lp-footer-bottom">
            <span>{{ __('landing.copyright', ['year' => date('Y'), 'name' => config('app.name')]) }}</span>
            <span>{{ __('landing.footer_made_prefix') }} <span lang="mr">{{ __('landing.footer_made_mr') }}</span> {{ __('landing.footer_made_suffix') }}</span>
            <span class="lp-footer-brand">{{ __('messages.powered_by') }} <strong>appixen.com</strong>A· {{ __('messages.free_trial_cta') }}</span>
        </div>
    </div>
</footer>

