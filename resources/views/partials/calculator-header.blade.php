@php
    $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
    $locale = $locale ?? app()->getLocale();
    $labelLang = $locale === 'en' ? 'mr' : $locale;
@endphp
<script defer src="{{ asset('js/alpine.min.js') }}?v={{ $jsV }}"></script>
<header class="lp-header" x-data="{ open: false, calculatorsOpen: false }">
    <div class="lp-container lp-header-inner">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ __('landing.home_aria', ['name' => config('app.name')]) }}">
            <span class="lp-brand-mark" aria-hidden="true">M</span>
            <span>{{ config('app.name') }}</span>
        </a>
        <nav class="lp-nav-links" aria-label="{{ __('messages.primary_nav') }}">
            <a href="{{ route('home') }}#features">{{ __('landing.nav_features') }}</a>
            <a href="{{ route('home') }}#modules">{{ __('landing.nav_modules') }}</a>
            <a href="{{ route('home') }}#how">{{ __('landing.nav_how') }}</a>
            <a href="{{ route('home') }}#faq">{{ __('landing.nav_faq') }}</a>
            <div class="lp-nav-dropdown" @click="calculatorsOpen = !calculatorsOpen" @click.outside="calculatorsOpen = false">
                <button class="lp-nav-dropdown-btn" :aria-expanded="calculatorsOpen.toString()">{{ __('landing.calculators') }} <span class="lp-nav-dropdown-caret">▾</span></button>
                <div class="lp-mega-menu" x-show="calculatorsOpen" x-cloak>
                    <div class="lp-mega-col">
                        <h4 class="lp-mega-group">{{ __('calculators.group_loans') }}</h4>
                        <a href="{{ route('calculators.emi') }}">{{ __('calculators.emi_title') }}</a>
                        <a href="{{ route('calculators.loan', ['type' => 'gold-loan']) }}">{{ __('calculators.gold_loan_title') }}</a>
                        <a href="{{ route('calculators.loan', ['type' => 'home-loan']) }}">{{ __('calculators.home_loan_title') }}</a>
                        <a href="{{ route('calculators.loan', ['type' => 'car-loan']) }}">{{ __('calculators.car_loan_title') }}</a>
                        <a href="{{ route('calculators.loan', ['type' => 'personal-loan']) }}">{{ __('calculators.personal_loan_title') }}</a>
                        <a href="{{ route('calculators.loan', ['type' => 'business-loan']) }}">{{ __('calculators.business_loan_title') }}</a>
                        <a href="{{ route('calculators.loan-prepayment') }}">{{ __('calculators.loan_prepayment_title') }}</a>
                    </div>
                    <div class="lp-mega-col">
                        <h4 class="lp-mega-group">{{ __('calculators.group_investment') }}</h4>
                        <a href="{{ route('calculators.sip') }}">{{ __('calculators.sip_title') }}</a>
                        <a href="{{ route('calculators.step-up-sip') }}">{{ __('calculators.step_up_sip_title') }}</a>
                        <a href="{{ route('calculators.ppf') }}">{{ __('calculators.ppf_title') }}</a>
                        <a href="{{ route('calculators.epf') }}">{{ __('calculators.epf_title') }}</a>
                        <a href="{{ route('calculators.nps') }}">{{ __('calculators.nps_title') }}</a>
                        <a href="{{ route('calculators.lumpsum') }}">{{ __('calculators.lumpsum_title') }}</a>
                        <a href="{{ route('calculators.cagr') }}">{{ __('calculators.cagr_title') }}</a>
                        <a href="{{ route('calculators.xirr') }}">{{ __('calculators.xirr_title') }}</a>
                    </div>
                    <div class="lp-mega-col">
                        <h4 class="lp-mega-group">{{ __('calculators.group_tax_retirement') }}</h4>
                        <a href="{{ route('calculators.interest') }}">{{ __('calculators.interest_title') }}</a>
                        <a href="{{ route('calculators.gst') }}">{{ __('calculators.gst_title') }}</a>
                        <a href="{{ route('calculators.income-tax') }}">{{ __('calculators.income_tax_title') }}</a>
                        <a href="{{ route('calculators.credit-card-repayment') }}">{{ __('calculators.credit_card_repayment_title') }}</a>
                        <a href="{{ route('calculators.gratuity') }}">{{ __('calculators.gratuity_title') }}</a>
                        <a href="{{ route('calculators.retirement') }}">{{ __('calculators.retirement_title') }}</a>
                        <a href="{{ route('calculators.take-home-salary') }}">{{ __('calculators.take_home_salary_title') }}</a>
                    </div>
                </div>
            </div>
            <a href="{{ route('tools.invoice-generator') }}" @class(['is-active' => request()->routeIs('tools.invoice-generator*')])>Free Invoice</a>
        </nav>
        <div class="lp-header-actions">
            <span class="lp-lang" aria-label="{{ __('messages.language') }}">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ $locale === 'mr' ? 'lp-lang-active' : '' }}" aria-label="Switch language to Marathi" @if ($locale === 'mr') aria-current="true" @endif>{{ __('messages.language_marathi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" class="{{ $locale === 'hi' ? 'lp-lang-active' : '' }}" aria-label="हिंदीत भाषा बदला" @if ($locale === 'hi') aria-current="true" @endif>{{ __('messages.language_hindi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ $locale === 'en' ? 'lp-lang-active' : '' }}" aria-label="भाषा अंग्रेज़ी में बदलें" @if ($locale === 'en') aria-current="true" @endif>{{ __('messages.language_english') }}</a>
            </span>
            @guest
                <a class="btn lp-btn lp-btn-ghost" href="{{ route('login') }}">{{ __('landing.login') }}</a>
                <a class="btn lp-btn lp-btn-primary" href="{{ route('register') }}">{{ __('landing.start_free') }}</a>
            @endauth
            @auth
                <a href="{{ route('otp.request') }}">{{ __('landing.nav_otp') }}</a>
            @endauth
            @auth
                @if (auth()->user()->isSuperAdmin())
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('admin.dashboard') }}">{{ __('landing.admin_panel') }}</a>
                @else
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('dashboard') }}">{{ __('landing.dashboard') }}</a>
                @endif
            @endauth
            <button type="button" class="lp-menu-btn" @click="open = !open" :aria-expanded="open.toString()" aria-controls="lp-mobile-nav" aria-label="{{ __('messages.menu') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <div class="lp-mobile-panel" id="lp-mobile-nav">
        <nav aria-label="{{ __('landing.nav_mobile') }}" x-show="open" x-cloak @click.outside="open = false">
            <a href="{{ route('home') }}#features" @click="open = false">{{ __('landing.nav_features') }}</a>
            <a href="{{ route('home') }}#modules" @click="open = false">{{ __('landing.nav_modules') }}</a>
            <a href="{{ route('home') }}#how" @click="open = false">{{ __('landing.nav_how') }}</a>
            <a href="{{ route('home') }}#faq" @click="open = false">{{ __('landing.nav_faq') }}</a>
            <div class="lp-mobile-calculators" @click="calculatorsOpen = !calculatorsOpen">
                <button class="lp-mobile-calc-btn" :aria-expanded="calculatorsOpen.toString()">{{ __('landing.calculators') }} <span class="lp-nav-dropdown-caret">▾</span></button>
                <div class="lp-mobile-calc-menu" x-show="calculatorsOpen" x-cloak>
                    <a href="{{ route('calculators.emi') }}" @click="open = false">{{ __('calculators.emi_title') }}</a>
                    <a href="{{ route('calculators.gst') }}" @click="open = false">{{ __('calculators.gst_title') }}</a>
                    <a href="{{ route('calculators.interest') }}" @click="open = false">{{ __('calculators.interest_title') }}</a>
                    <a href="{{ route('calculators.sip') }}" @click="open = false">{{ __('calculators.sip_title') }}</a>
                    <a href="{{ route('calculators.ppf') }}" @click="open = false">{{ __('calculators.ppf_title') }}</a>
                    <a href="{{ route('calculators.income-tax') }}" @click="open = false">{{ __('calculators.income_tax_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'gold-loan']) }}" @click="open = false">{{ __('calculators.gold_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'home-loan']) }}" @click="open = false">{{ __('calculators.home_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'car-loan']) }}" @click="open = false">{{ __('calculators.car_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'personal-loan']) }}" @click="open = false">{{ __('calculators.personal_loan_title') }}</a>
                    <a href="{{ route('calculators.loan', ['type' => 'business-loan']) }}" @click="open = false">{{ __('calculators.business_loan_title') }}</a>
                    <a href="{{ route('calculators.step-up-sip') }}" @click="open = false">{{ __('calculators.step_up_sip_title') }}</a>
                    <a href="{{ route('calculators.epf') }}" @click="open = false">{{ __('calculators.epf_title') }}</a>
                    <a href="{{ route('calculators.nps') }}" @click="open = false">{{ __('calculators.nps_title') }}</a>
                    <a href="{{ route('calculators.gratuity') }}" @click="open = false">{{ __('calculators.gratuity_title') }}</a>
                    <a href="{{ route('calculators.retirement') }}" @click="open = false">{{ __('calculators.retirement_title') }}</a>
                    <a href="{{ route('calculators.lumpsum') }}" @click="open = false">{{ __('calculators.lumpsum_title') }}</a>
                    <a href="{{ route('calculators.cagr') }}" @click="open = false">{{ __('calculators.cagr_title') }}</a>
                    <a href="{{ route('calculators.xirr') }}" @click="open = false">{{ __('calculators.xirr_title') }}</a>
                    <a href="{{ route('calculators.credit-card-repayment') }}" @click="open = false">{{ __('calculators.credit_card_repayment_title') }}</a>
                    <a href="{{ route('calculators.loan-prepayment') }}" @click="open = false">{{ __('calculators.loan_prepayment_title') }}</a>
                    <a href="{{ route('calculators.take-home-salary') }}" @click="open = false">{{ __('calculators.take_home_salary_title') }}</a>
                </div>
            </div>
            <a href="{{ route('tools.invoice-generator') }}" @click="open = false" @class(['is-active' => request()->routeIs('tools.invoice-generator*')])>Free Invoice</a>
            @auth
                <a href="{{ route('otp.request') }}" @click="open = false">{{ __('landing.nav_otp') }}</a>
            @endauth
            <span class="lp-mobile-lang">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ $locale === 'mr' ? 'lp-lang-active' : '' }}" aria-label="Switch language to Marathi">{{ __('messages.language_marathi') }}</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" class="{{ $locale === 'hi' ? 'lp-lang-active' : '' }}" aria-label="हिंदीत भाषा बदला">{{ __('messages.language_hindi') }}</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ $locale === 'en' ? 'lp-lang-active' : '' }}" aria-label="भाषा अंग्रेज़ी में बदलें">{{ __('messages.language_english') }}</a>
            </span>
        </nav>
    </div>
</header>
