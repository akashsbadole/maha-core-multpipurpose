<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <title>{{ config('app.name') }} — {{ __('landing.title') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
        $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
        $locale = app()->getLocale();
        $labelLang = $locale === 'en' ? 'mr' : $locale;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
    <link rel="canonical" href="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}">
    <meta name="author" content="Appixen">
    <meta name="publisher" content="Appixen">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Appixen">
    <meta property="og:title" content="{{ config('app.name') }} — {{ __('landing.title') }}">
    <meta property="og:description" content="{{ __('landing.meta_description') }}">
    <meta property="og:url" content="{{ rtrim(config('app.url', 'http://localhost:8000'), '/') }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ config('app.name') }} — {{ __('landing.title') }}">
    <meta name="twitter:description" content="{{ __('landing.meta_description') }}">
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "Organization",
        "name": "{{ config('app.name') }}",
        "url": "https://appixen.com",
        "logo": "https://appixen.com/logo.png"
    }
    </script>
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>

<header class="lp-header" x-data="{ open: false }">
    <div class="lp-container lp-header-inner">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ __('landing.home_aria', ['name' => config('app.name')]) }}">
            <span class="lp-brand-mark" aria-hidden="true">M</span>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="lp-nav-links" aria-label="{{ __('messages.primary_nav') }}">
            <a href="#features">{{ __('landing.nav_features') }}</a>
            <a href="#modules">{{ __('landing.nav_modules') }}</a>
            <a href="#how">{{ __('landing.nav_how') }}</a>
            <a href="#faq">{{ __('landing.nav_faq') }}</a>
            <a href="{{ route('calculators.emi') }}">{{ __('landing.nav_tools') }}</a>
        </nav>

        <div class="lp-header-actions">
            <span class="lp-lang" aria-label="{{ __('messages.language') }}">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ $locale === 'mr' ? 'lp-lang-active' : '' }}" @if ($locale === 'mr') aria-current="true" @endif>{{ __('messages.language_marathi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" class="{{ $locale === 'hi' ? 'lp-lang-active' : '' }}" @if ($locale === 'hi') aria-current="true" @endif>{{ __('messages.language_hindi') }}</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ $locale === 'en' ? 'lp-lang-active' : '' }}" @if ($locale === 'en') aria-current="true" @endif>{{ __('messages.language_english') }}</a>
            </span>
            @auth
                @if (auth()->user()->isSuperAdmin())
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('admin.dashboard') }}">{{ __('landing.admin_panel') }}</a>
                @else
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('dashboard') }}">{{ __('landing.dashboard') }}</a>
                @endif
            @else
                <a class="btn lp-btn lp-btn-ghost" href="{{ route('login') }}">{{ __('landing.login') }}</a>
                <a class="btn lp-btn lp-btn-primary" href="{{ route('register') }}">{{ __('landing.start_free') }}</a>
            @endauth
            <button type="button" class="lp-menu-btn" @click="open = !open" :aria-expanded="open.toString()" aria-controls="lp-mobile-nav" aria-label="{{ __('messages.menu') }}">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <div class="lp-mobile-panel" id="lp-mobile-nav">
        <nav aria-label="{{ __('landing.nav_mobile') }}" x-show="open" x-cloak @click.outside="open = false">
            <a href="#features" @click="open = false">{{ __('landing.nav_features') }}</a>
            <a href="#modules" @click="open = false">{{ __('landing.nav_modules') }}</a>
            <a href="#how" @click="open = false">{{ __('landing.nav_how') }}</a>
            <a href="#faq" @click="open = false">{{ __('landing.nav_faq') }}</a>
            <span class="lp-mobile-lang">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ $locale === 'mr' ? 'lp-lang-active' : '' }}">{{ __('messages.language_marathi') }}</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" class="{{ $locale === 'hi' ? 'lp-lang-active' : '' }}">{{ __('messages.language_hindi') }}</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ $locale === 'en' ? 'lp-lang-active' : '' }}">{{ __('messages.language_english') }}</a>
            </span>
        </nav>
    </div>
</header>

<main id="main-content" tabindex="-1">
    {{-- Hero --}}
    <section class="lp-hero">
        <div class="lp-container lp-hero-inner">
            <div class="lp-hero-copy">
                <span class="lp-eyebrow">
                    <span class="lp-eyebrow-dot" aria-hidden="true"></span>
                    {{ __('landing.eyebrow') }} &bull; <span lang="{{ $locale === 'hi' ? 'hi' : 'mr' }}">{{ __('landing.eyebrow_alt') }}</span>
                </span>
                <h1>{{ __('landing.hero_title_1') }} <span class="lp-gradient">{{ __('landing.hero_title_highlight') }}</span> {{ __('landing.hero_title_2') }}</h1>
                <p class="lp-hero-mr" lang="mr">{{ __('messages.guest_tagline_sub') }}</p>
                <p class="lp-hero-sub">{{ __('landing.hero_sub') }}</p>

                <div class="lp-hero-ctas">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('admin.dashboard') }}">{{ __('landing.admin_panel') }}</a>
                        @else
                            <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('dashboard') }}">{{ __('landing.go_to_dashboard') }}</a>
                        @endif
                    @else
                        <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('register') }}">{{ __('landing.cta_start_trial') }}</a>
                        <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('calculators.emi') }}">{{ __('calculators.free_calculators') }}</a>
                        <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('login') }}">{{ __('landing.login') }}</a>
                    @endauth
                </div>

                <ul class="lp-trust">
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        {{ __('landing.trust_1') }}
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        {{ __('landing.trust_2') }}
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        {{ __('landing.trust_3') }}
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        {{ __('landing.trust_4') }}
                    </li>
                </ul>

                <p class="lp-hero-types">{{ __('landing.hero_types_prefix') }} <strong>{{ __('landing.hero_types_retail') }}</strong> <span aria-hidden="true">·</span> {{ __('landing.hero_types_society') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_pharmacy') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_clinic') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_coaching') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_gym') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_events') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_tailor') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_salon') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_agri') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_dairy') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_transport') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_builder') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_photographer') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_broker') }} <span aria-hidden="true">·</span> {{ __('landing.hero_types_driving_school') }}</p>
            </div>

            <div class="lp-hero-demo" x-data="{ step: 1 }">
                <ol class="lp-steps-nav" aria-label="{{ __('landing.steps_aria') }}">
                    <li><button type="button" @click="step = 1" :aria-current="step === 1 && 'step'" :class="step === 1 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">1</span> {{ __('landing.step_1') }}</button></li>
                    <li><button type="button" @click="step = 2" :aria-current="step === 2 && 'step'" :class="step === 2 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">2</span> {{ __('landing.step_2') }}</button></li>
                    <li><button type="button" @click="step = 3" :aria-current="step === 3 && 'step'" :class="step === 3 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">3</span> {{ __('landing.step_3') }}</button></li>
                </ol>

                <div class="lp-window-wrap">
                    <div class="lp-window">
                        <div class="lp-window-bar" aria-hidden="true">
                            <span class="lp-window-dots"><i></i><i></i><i></i></span>
                            <span class="lp-window-url">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                {{ config('app.name') }} · {{ __('landing.window_dashboard') }}
                            </span>
                            <span class="lp-window-spacer"></span>
                        </div>

                        <div class="lp-demo-panels">
                            {{-- Step 1: the invoice --}}
                            <div class="lp-mock" role="img" aria-label="{{ __('landing.mock_invoice_aria') }}" x-show="step === 1" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">{{ __('landing.mock_invoice_title') }}</p>
                                        <p class="lp-mock-invno">INV/2026-27/0001</p>
                                        <p class="lp-mock-shop">{{ __('landing.mock_shop') }}</p>
                                    </div>
                                    <span class="badge unpaid">{{ __('landing.badge_unpaid') }}</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>{{ __('landing.mock_item_atta') }} <span class="lp-mock-muted">&times; 1</span></span>
                                    <span class="lp-mock-amt">&#8377;540.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>{{ __('landing.mock_item_oil') }} <span class="lp-mock-muted">&times; 2</span></span>
                                    <span class="lp-mock-amt">&#8377;360.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>{{ __('landing.mock_item_sugar') }} <span class="lp-mock-muted">&times; 1</span></span>
                                    <span class="lp-mock-amt">&#8377;120.00</span>
                                </div>
                                <div class="lp-mock-totals">
                                    <div class="lp-mock-row"><span>{{ __('messages.subtotal') }}</span><span>&#8377;1,020.00</span></div>
                                    <div class="lp-mock-row"><span>{{ __('messages.cgst') }} 2.5%</span><span>&#8377;25.50</span></div>
                                    <div class="lp-mock-row"><span>{{ __('messages.sgst') }} 2.5%</span><span>&#8377;25.50</span></div>
                                </div>
                                <div class="lp-mock-grand">
                                    <span>{{ __('messages.total') }}</span>
                                    <span>&#8377;1,071.00</span>
                                </div>
                                <p class="lp-mock-foot-note">{{ __('landing.mock_invoice_foot') }}</p>
                            </div>

                            {{-- Step 2: the payment --}}
                            <div class="lp-mock" x-show="step === 2" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">{{ __('landing.mock_payment_title') }}</p>
                                        <p class="lp-mock-invno">{{ __('landing.mock_payment_amount') }}</p>
                                        <p class="lp-mock-shop">{{ __('landing.mock_allocated') }}</p>
                                    </div>
                                    <span class="badge paid">{{ __('messages.badge_paid') }}</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>{{ __('landing.mock_payment_row') }}</span>
                                    <span class="lp-mock-amt">&#8377;1,071.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>{{ __('landing.mock_balance_after') }}</span>
                                    <span class="lp-mock-amt">&#8377;0.00</span>
                                </div>
                                <p class="lp-mock-foot-note">{{ __('landing.mock_payment_foot') }}</p>
                                <div class="lp-mock-foot">
                                    <span class="badge paid">{{ __('landing.badge_paid_upi') }}</span>
                                </div>
                            </div>

                            {{-- Step 3: WhatsApp + PDF --}}
                            <div class="lp-mock" x-show="step === 3" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">{{ __('landing.mock_whatsapp_title') }}</p>
                                        <p class="lp-mock-invno" lang="mr">{{ __('landing.mock_sent') }}</p>
                                        <p class="lp-mock-shop">{{ __('landing.mock_signed_link') }}</p>
                                    </div>
                                    <span class="badge paid">{{ __('messages.badge_paid') }}</span>
                                </div>
                                <div class="lp-chat" aria-hidden="true">
                                    <p lang="mr">{{ __('landing.mock_chat') }}</p>
                                    <p class="lp-chat-link">…/s/invoice/…</p>
                                </div>
                                <p class="lp-mock-foot-note">{{ __('landing.mock_whatsapp_foot') }}</p>
                                <div class="lp-mock-foot">
                                    <span class="badge">{{ __('landing.badge_reminder_sent') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lp-chip lp-chip-1" aria-hidden="true">
                        <span class="lp-chip-icon lp-chip-icon--indigo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        </span>
                        <span><strong>&#8377;18,450</strong><span class="lp-chip-sub">{{ __('landing.chip_collections') }}</span></span>
                    </div>
                    <div class="lp-chip lp-chip-2" aria-hidden="true">
                        <span class="lp-chip-icon lp-chip-icon--green">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/></svg>
                        </span>
                        <span><strong>&#8377;6,200 {{ __('landing.chip_recovered_word') }}</strong><span class="lp-chip-sub">{{ __('landing.chip_recovered') }}</span></span>
                    </div>
                </div>

                <p class="lp-demo-caption">{{ __('landing.demo_caption') }}</p>
            </div>
        </div>
    </section>

    {{-- Features: bento grid --}}
    <section class="lp-section" id="features">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">{{ __('landing.features_eyebrow') }}</span>
                <h2>{{ __('landing.features_title') }}</h2>
                <p>{{ __('landing.features_sub') }}</p>
            </div>

            <div class="lp-bento">
                <article class="lp-bcard lp-bcard--wide lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--indigo" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20l-2-1.4L14 22l-2-1.4L10 22l-2-1.4L6 22z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_invoice_title') }}</h3>
                    <p>{{ __('landing.feature_invoice_body') }}</p>
                    <div class="lp-mini-invoice" aria-hidden="true">
                        <div class="lp-mini-row"><span>{{ __('landing.mini_atta') }}</span><span>₹540.00</span></div>
                        <div class="lp-mini-row"><span>{{ __('landing.mini_oil') }}</span><span>₹360.00</span></div>
                        <div class="lp-mini-row lp-mini-tax"><span>{{ __('landing.mini_tax') }}</span><span>₹51.00</span></div>
                        <div class="lp-mini-row lp-mini-total"><span>{{ __('messages.total') }}</span><span>₹1,071.00</span></div>
                    </div>
                </article>

                <article class="lp-bcard lp-bcard--tall lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--green" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.8 9.4c.5 2.6 3.6 5 6.2 5.7l1.5-2-2.9-1.4-1.3 1a7.2 7.2 0 0 1-2-2.3l1-1.3-1.4-2.9-2 2.1c-.3.3-.3.7-.1 1.1z"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_whatsapp_title') }}</h3>
                    <p>{{ __('landing.feature_whatsapp_body') }}</p>
                    <div class="lp-mini-chat" aria-hidden="true">
                        <p lang="mr">{{ __('landing.mini_chat') }}</p>
                        <span class="lp-mini-chat-time">10:00 AM ✓✓</span>
                    </div>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--amber" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/><path d="M8.5 7H16M8.5 11H13"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_ledger_title') }}</h3>
                    <p>{{ __('landing.feature_ledger_body') }}</p>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--indigo" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_summary_title') }}</h3>
                    <p>{{ __('landing.feature_summary_body') }}</p>
                    <div class="lp-mini-bars" aria-hidden="true">
                        <span style="height:38%"></span><span style="height:62%"></span><span style="height:45%"></span><span style="height:78%"></span><span style="height:58%"></span><span style="height:92%"></span><span style="height:70%"></span>
                    </div>
                </article>

                <article class="lp-bcard lp-bcard--wide lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--violet" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_corrections_title') }}</h3>
                    <p>{{ __('landing.feature_corrections_body') }}</p>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--cyan" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_staff_title') }}</h3>
                    <p>{{ __('landing.feature_staff_body') }}</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Modules: searchable grid; clicking a card opens its details in a popup. Data-driven on purpose: adding a
         module = one id in $lpModuleIds + its landing.* keys (tab_/tag_/label_/{id}_title/{id}_body/{id}_li_1..5). --}}
    <section class="lp-section lp-section-alt" id="modules">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">{{ __('landing.modules_eyebrow') }}</span>
                <h2>{{ __('landing.modules_title') }}</h2>
                <p>{{ __('landing.modules_sub') }}</p>
            </div>

            @php
                $lpModuleIds = ['retail', 'society', 'pharmacy', 'clinic', 'coaching', 'gym', 'events', 'tailor', 'salon', 'agri', 'dairy', 'transport', 'builder', 'photographer', 'broker', 'driving_school', 'core'];
                $lpModuleTabs = collect($lpModuleIds)->map(function ($id) {
                    $local = mb_strtolower(__('landing.tab_'.$id).' '.__('landing.tag_'.$id).' '.__('landing.label_'.$id).' '.__('landing.'.$id.'_title'));
                    $english = mb_strtolower(__('landing.tab_'.$id, [], 'en').' '.__('landing.tag_'.$id, [], 'en').' '.__('landing.label_'.$id, [], 'en').' '.__('landing.'.$id.'_title', [], 'en'));
                    return ['id' => $id, 'search' => trim($local.' '.$english)];
                })->values()->all();
            @endphp

            <div class="lp-tabs" x-data="{ tab: 'retail', open: false, q: '', tabs: @js($lpModuleTabs), showing: @js(__('landing.modules_showing')),
                isVisible(id) { const t = this.tabs.find(t => t.id === id); const q = this.q.trim().toLowerCase(); return !q || (t && t.search.includes(q)); },
                visibleTabs() { return this.tabs.filter(t => this.isVisible(t.id)); },
                countText() { return this.showing.replace(':count', this.visibleTabs().length).replace(':total', this.tabs.length); },
                openModule(id) { this.tab = id; this.open = true; this.$nextTick(() => { if (this.$refs.moduleClose) this.$refs.moduleClose.focus(); }); },
                closeModule() { if (!this.open) return; this.open = false; this.$nextTick(() => { const b = document.getElementById('module-' + this.tab); if (b) b.focus(); }); },
                trapTab(e) { const f = Array.from(this.$refs.moduleDialog.querySelectorAll('button:not([disabled]), [href], [tabindex]:not([tabindex=-1])')).filter(el => el.offsetParent !== null); if (!f.length) return; const first = f[0], last = f[f.length - 1]; if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); } else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); } },
                move(d, fromId) { const v = this.visibleTabs(); const i = v.findIndex(t => t.id === fromId); if (i < 0 || !v.length) return; const b = document.getElementById('module-' + v[(i + d + v.length) % v.length].id); if (b) b.focus(); },
                jump(toEnd) { const v = this.visibleTabs(); if (!v.length) return; const b = document.getElementById('module-' + (toEnd ? v[v.length - 1].id : v[0].id)); if (b) b.focus(); }
            }">
                <div class="lp-module-search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" :value="q" @input="q = $event.target.value" placeholder="{{ __('landing.modules_search_placeholder') }}" aria-label="{{ __('landing.modules_search_placeholder') }}" autocomplete="off">
                    <button type="button" class="lp-module-search-clear" x-show="q" x-cloak @click="q = ''" aria-label="{{ __('landing.modules_search_clear') }}">&times;</button>
                </div>
                <p class="lp-module-meta" x-text="countText()" aria-live="polite"></p>

                <div class="lp-module-grid" role="group" aria-label="{{ __('landing.business_type') }}">
                    @foreach ($lpModuleIds as $lpModuleId)
                        <button type="button" class="lp-module-card" id="module-{{ $lpModuleId }}" aria-haspopup="dialog" :class="tab === '{{ $lpModuleId }}' && 'is-selected'" @click="openModule('{{ $lpModuleId }}')" @keydown.arrow-right.prevent="move(1, '{{ $lpModuleId }}')" @keydown.arrow-left.prevent="move(-1, '{{ $lpModuleId }}')" @keydown.home.prevent="jump(false)" @keydown.end.prevent="jump(true)" x-show="isVisible('{{ $lpModuleId }}')">
                            <span class="lp-module-tag">{{ __('landing.tag_'.$lpModuleId) }}</span>
                            <span class="lp-module-label" lang="{{ $labelLang }}">{{ __('landing.label_'.$lpModuleId) }}</span>
                            <strong class="lp-module-card-title">{{ __('landing.'.$lpModuleId.'_title') }}</strong>
                            <span class="lp-module-card-body">{{ __('landing.'.$lpModuleId.'_body') }}</span>
                        </button>
                    @endforeach
                </div>

                <p class="lp-module-empty" x-show="visibleTabs().length === 0" x-cloak>{{ __('landing.modules_no_results') }}</p>

                <div class="lp-modal" x-show="open" x-cloak x-effect="document.body.style.overflow = open ? 'hidden' : ''" @keydown.escape.window="closeModule()"
                    x-transition:enter="lp-modal-enter-active" x-transition:enter-start="lp-modal-enter-from" x-transition:enter-end="lp-modal-enter-to"
                    x-transition:leave="lp-modal-leave-active" x-transition:leave-start="lp-modal-leave-from" x-transition:leave-end="lp-modal-leave-to">
                    <div class="lp-modal-backdrop" @click="closeModule()" aria-hidden="true"></div>
                    <div class="lp-modal-dialog" role="dialog" aria-modal="true" :aria-labelledby="'module-dialog-title-' + tab" x-ref="moduleDialog" @keydown.tab="trapTab($event)"
                        x-transition:enter="lp-modal-dialog-enter-active" x-transition:enter-start="lp-modal-dialog-enter-from" x-transition:enter-end="lp-modal-dialog-enter-to"
                        x-transition:leave="lp-modal-dialog-leave-active" x-transition:leave-start="lp-modal-dialog-leave-from" x-transition:leave-end="lp-modal-dialog-leave-to">
                        <button type="button" class="lp-modal-close" x-ref="moduleClose" @click="closeModule()" aria-label="{{ __('landing.modules_close') }}">&times;</button>
                        <div class="lp-tabpanels">
                    @foreach ($lpModuleIds as $lpModuleId)
                        <article class="lp-panel" id="panel-{{ $lpModuleId }}" tabindex="0" x-show="tab === '{{ $lpModuleId }}'" x-cloak>
                            <span class="lp-module-tag">{{ __('landing.tag_'.$lpModuleId) }}</span>
                            <span class="lp-module-label" lang="{{ $labelLang }}">{{ __('landing.label_'.$lpModuleId) }}</span>
                            <h3 id="module-dialog-title-{{ $lpModuleId }}">{{ __('landing.'.$lpModuleId.'_title') }}</h3>
                            <p>{{ __('landing.'.$lpModuleId.'_body') }}</p>
                            <ul>
                                @for ($lpLi = 1; $lpLi <= 5; $lpLi++)
                                    <li>{{ __('landing.'.$lpModuleId.'_li_'.$lpLi) }}</li>
                                @endfor
                            </ul>
                        </article>
                    @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="lp-section" id="how">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">{{ __('landing.how_eyebrow') }}</span>
                <h2>{{ __('landing.how_title') }}</h2>
                <p>{{ __('landing.how_sub') }}</p>
            </div>

            <div class="lp-steps">
                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">1</span>
                    <h3>{{ __('landing.step1_title') }}</h3>
                    <p>{{ __('landing.step1_body') }}</p>
                </article>

                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">2</span>
                    <h3>{{ __('landing.step2_title') }}</h3>
                    <p>{{ __('landing.step2_body') }}</p>
                </article>

                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">3</span>
                    <h3>{{ __('landing.step3_title') }}</h3>
                    <p>{{ __('landing.step3_body') }}</p>
                </article>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="lp-section lp-section-alt" id="faq">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">{{ __('landing.faq_eyebrow') }}</span>
                <h2>{{ __('landing.faq_title') }}</h2>
            </div>

            <div class="lp-faq">
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>{{ __('landing.faq_q1') }}</summary>
                    <p>{{ __('landing.faq_a1') }}</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>{{ __('landing.faq_q2') }}</summary>
                    <p>{{ __('landing.faq_a2') }}</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>{{ __('landing.faq_q3') }}</summary>
                    <p>{{ __('landing.faq_a3') }}</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>{{ __('landing.faq_q4') }}</summary>
                    <p>{{ __('landing.faq_a4') }}</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>{{ __('landing.faq_q5') }}</summary>
                    <p>{{ __('landing.faq_a5') }}</p>
                </details>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="lp-section">
        <div class="lp-container">
            <div class="lp-cta-band lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <h2>{{ __('landing.cta_title') }}</h2>
                <p><span lang="mr">{{ __('landing.cta_mr') }}</span> {{ __('landing.cta_body') }}</p>
                <div class="lp-cta-actions">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('admin.dashboard') }}">{{ __('landing.admin_panel') }}</a>
                        @else
                            <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('dashboard') }}">{{ __('landing.go_to_dashboard') }}</a>
                        @endif
                    @else
                        <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('register') }}">{{ __('landing.cta_start_trial') }}</a>
                        <a class="lp-cta-login" href="{{ route('login') }}">{{ __('landing.cta_already') }}</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>
</main>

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
                <a href="#features">{{ __('landing.nav_features') }}</a>
                <a href="#modules">{{ __('landing.nav_modules') }}</a>
                <a href="#how">{{ __('landing.nav_how') }}</a>
                <a href="#faq">{{ __('landing.nav_faq') }}</a>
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
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" @if ($locale === 'mr') aria-current="true" @endif><span lang="mr">{{ __('messages.language_marathi') }}</span></a>
                <a href="{{ route('lang.switch', 'hi') }}" lang="hi" @if ($locale === 'hi') aria-current="true" @endif>{{ __('messages.language_hindi') }}</a>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" @if ($locale === 'en') aria-current="true" @endif>{{ __('messages.language_english') }}</a>
            </nav>
        </div>

        <div class="lp-footer-bottom">
            <span>{{ __('landing.copyright', ['year' => date('Y'), 'name' => config('app.name')]) }}</span>
            <span>{{ __('landing.footer_made_prefix') }} <span lang="mr">{{ __('landing.footer_made_mr') }}</span> {{ __('landing.footer_made_suffix') }}</span>
            <span class="lp-footer-brand">{{ __('messages.powered_by') }} <strong>appixen.com</strong> · {{ __('messages.free_trial_cta') }}</span>
        </div>
    </div>
</footer>

<script>
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
    /* Safety net: if anything prevents reveal, show all content anyway. */
    window.addEventListener('load', function () {
        setTimeout(function () {
            document.querySelectorAll('.lp-reveal').forEach(function (el) { el.classList.add('is-in'); });
        }, 3000);
    });
</script>
<script defer src="{{ asset('js/alpine-intersect.min.js') }}?v={{ $jsV }}"></script>
<script defer src="{{ asset('js/alpine.min.js') }}?v={{ $jsV }}"></script>
@include('partials.cookie-consent')
</body>
</html>
