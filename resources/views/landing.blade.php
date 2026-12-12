<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MahaCore — Marathi-first GST billing, udhari ledger and WhatsApp reminders for Maharashtra small businesses. Start free for 30 days with mobile-number login.">
    <title>{{ config('app.name') }} — GST Billing, Udhari Ledger &amp; WhatsApp Reminders</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="lp-header">
    <div class="lp-container lp-header-inner">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
            <span class="lp-brand-mark" aria-hidden="true">M</span>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="lp-nav-links" aria-label="Primary">
            <a href="#features">Features</a>
            <a href="#modules">Modules</a>
            <a href="#how">How it works</a>
        </nav>

        <div class="lp-header-actions">
            <span class="lp-lang" aria-label="Language">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ app()->getLocale() === 'mr' ? 'lp-lang-active' : '' }}" @if (app()->getLocale() === 'mr') aria-current="true" @endif>मराठी</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'lp-lang-active' : '' }}" @if (app()->getLocale() === 'en') aria-current="true" @endif>English</a>
            </span>
            @auth
                <a class="btn lp-btn lp-btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a class="btn lp-btn lp-btn-ghost" href="{{ route('login') }}">Login</a>
                <a class="btn lp-btn lp-btn-primary" href="{{ route('register') }}">Start free</a>
            @endauth
        </div>
    </div>
</header>

<main id="main-content" tabindex="-1">
    {{-- Hero --}}
    <section class="lp-hero">
        <div class="lp-container lp-hero-grid">
            <div>
                <span class="lp-eyebrow">
                    <span class="lp-eyebrow-dot" aria-hidden="true"></span>
                    Marathi-first &bull; <span lang="mr">मराठीतून वापरा</span>
                </span>
                <h1>GST billing, <span class="lp-highlight">udhari ledger</span> &amp; WhatsApp reminders — built for Maharashtra businesses</h1>
                <p class="lp-hero-mr" lang="mr">जीएसटी बिल, उधारी खाते आणि WhatsApp आठवण — मराठीत सोपं, रोजच्या व्यवहारासाठी तयार.</p>
                <p class="lp-hero-sub">Create a proper GST invoice, record the payment, and watch the party ledger update itself — payments settle the oldest bill first. Then send the bill on WhatsApp with one tap, or let daily reminders chase the udhari for you.</p>

                <div class="lp-hero-ctas">
                    @auth
                        <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('dashboard') }}">Go to dashboard</a>
                    @else
                        <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('register') }}">Start free 30-day trial</a>
                        <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('login') }}">Login</a>
                    @endauth
                </div>

                <ul class="lp-trust">
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        Mobile-number login
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        No card needed for the trial
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        Marathi + English UI
                    </li>
                </ul>
            </div>

            <div class="lp-hero-visual">
                <div class="lp-mock" role="img" aria-label="Sample GST invoice INV/2026-27/0001 for a total of 1,071 rupees, marked paid">
                    <div class="lp-mock-head">
                        <div>
                            <p class="lp-mock-title">GST Invoice</p>
                            <p class="lp-mock-invno">INV/2026-27/0001</p>
                            <p class="lp-mock-shop">Mehta Kirana &mdash; Pune</p>
                        </div>
                        <span class="badge paid">Paid</span>
                    </div>

                    <div class="lp-mock-row">
                        <span>गहू पीठ &middot; Atta 10 kg <span class="lp-mock-muted">&times; 1</span></span>
                        <span>&#8377;540.00</span>
                    </div>
                    <div class="lp-mock-row">
                        <span>Refined oil 1 L <span class="lp-mock-muted">&times; 2</span></span>
                        <span>&#8377;360.00</span>
                    </div>
                    <div class="lp-mock-row">
                        <span>साखर &middot; Sugar 5 kg <span class="lp-mock-muted">&times; 1</span></span>
                        <span>&#8377;120.00</span>
                    </div>

                    <div class="lp-mock-totals">
                        <div class="lp-mock-row"><span>Subtotal</span><span>&#8377;1,020.00</span></div>
                        <div class="lp-mock-row"><span>CGST 2.5%</span><span>&#8377;25.50</span></div>
                        <div class="lp-mock-row"><span>SGST 2.5%</span><span>&#8377;25.50</span></div>
                    </div>

                    <div class="lp-mock-grand">
                        <span>Total</span>
                        <span>&#8377;1,071.00</span>
                    </div>

                    <div class="lp-mock-foot">
                        <span class="badge paid">Paid via UPI</span>
                        <span class="badge">WhatsApp reminder sent</span>
                    </div>
                </div>

                <div class="lp-chip lp-chip-1">
                    <strong>&#8377;18,450</strong>
                    <span>Collections today</span>
                </div>
                <div class="lp-chip lp-chip-2">
                    <strong>&#8377;6,200 recovered</strong>
                    <span>Udhari recovered via WhatsApp</span>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="lp-section" id="features">
        <div class="lp-container">
            <div class="lp-section-head">
                <span class="lp-section-eyebrow">Features</span>
                <h2>Everything you need to bill, track and collect</h2>
                <p>One simple core for invoices, payments and reminders — no spreadsheets, no registers lost under the counter.</p>
            </div>

            <div class="lp-feature-grid">
                <article class="lp-card">
                    <span class="lp-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20l-2-1.4L14 22l-2-1.4L10 22l-2-1.4L6 22z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg>
                    </span>
                    <h3>GST Invoicing</h3>
                    <p>Proper tax invoices like INV/2026-27/0001 with a clear CGST/SGST breakup, ready to print or share as a PDF.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/><path d="M8.5 7H16M8.5 11H13"/></svg>
                    </span>
                    <h3>Ledger &amp; Udhari</h3>
                    <p>A party-wise khata for every customer. Each payment is allocated to the oldest bill first, so the outstanding balance is always clear.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.8 9.4c.5 2.6 3.6 5 6.2 5.7l1.5-2-2.9-1.4-1.3 1a7.2 7.2 0 0 1-2-2.3l1-1.3-1.4-2.9-2 2.1c-.3.3-.3.7-.1 1.1z"/></svg>
                    </span>
                    <h3>WhatsApp Reminders &amp; PDF Bills</h3>
                    <p>One-tap reminders on WhatsApp, plus daily Cloud API reminders. Customers open a signed 7-day link to view or download the PDF bill.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                    </span>
                    <h3>Owner Daily Summary</h3>
                    <p>Today&rsquo;s sales, collections and outstanding udhari in one glanceable summary — know exactly where the business stands.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Modules --}}
    <section class="lp-section lp-section-alt" id="modules">
        <div class="lp-container">
            <div class="lp-section-head">
                <span class="lp-section-eyebrow">Modules</span>
                <h2>One core, a module for your kind of business</h2>
                <p>Start with the billing and ledger core, then switch on the module that matches how you actually work.</p>
            </div>

            <div class="lp-module-grid">
                <article class="lp-card">
                    <span class="lp-module-tag">Retail</span>
                    <span class="lp-module-label" lang="mr">दुकान / व्यापार</span>
                    <h3>Shop</h3>
                    <p>Fast counter billing with an udhari khata for regulars — bills, payments and WhatsApp reminders in one flow.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-module-tag">Housing Society</span>
                    <span class="lp-module-label" lang="mr">गृहनिर्माण सोसायटी</span>
                    <h3>Society</h3>
                    <p>Flats and members, monthly maintenance bills, plus complaints and notices for the committee to track.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-module-tag">Pharmacy</span>
                    <span class="lp-module-label" lang="mr">मेडिकल स्टोअर</span>
                    <h3>Medical store</h3>
                    <p>Batch-wise stock sold FEFO, expiry alerts before medicines go bad, and refill reminders for regular patients.</p>
                </article>

                <article class="lp-card">
                    <span class="lp-module-tag">Clinic</span>
                    <span class="lp-module-label" lang="mr">दवाखाना</span>
                    <h3>Clinic</h3>
                    <p>Patient queue tokens for the day&rsquo;s OPD, visit records and prescriptions, with follow-up reminders on WhatsApp.</p>
                </article>

                <article class="lp-card lp-module-last">
                    <span class="lp-module-tag">General / Core</span>
                    <span class="lp-module-label" lang="mr">इतर</span>
                    <h3>Core only</h3>
                    <p>Just the essentials for any business — GST invoicing, parties, payments, PDF bills, staff logins and settings.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="lp-section" id="how">
        <div class="lp-container">
            <div class="lp-section-head">
                <span class="lp-section-eyebrow">How it works</span>
                <h2>Up and running in three steps</h2>
                <p>From registration to collection — most businesses send their first bill the same day.</p>
            </div>

            <div class="lp-steps">
                <article class="lp-step">
                    <span class="lp-step-num" aria-hidden="true">01</span>
                    <h3>Register with your mobile number</h3>
                    <p>Start your 30-day free trial, pick your business type, and set up in minutes — in Marathi or English.</p>
                </article>

                <article class="lp-step">
                    <span class="lp-step-num" aria-hidden="true">02</span>
                    <h3>Create a GST bill or khata entry</h3>
                    <p>Add the party, make the invoice, and the ledger tracks what is paid and what is still udhari.</p>
                </article>

                <article class="lp-step">
                    <span class="lp-step-num" aria-hidden="true">03</span>
                    <h3>Remind on WhatsApp &amp; collect</h3>
                    <p>Send the signed PDF bill link on WhatsApp. When they pay, the oldest bill settles first — automatically.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="lp-section" style="padding-top:0">
        <div class="lp-container">
            <div class="lp-cta-band">
                <h2>Try free for 30 days</h2>
                <p><span lang="mr">आजच सुरू करा</span> — no card needed, mobile-number login, and a full Marathi + English interface for your whole team.</p>
                <div class="lp-cta-actions">
                    @auth
                        <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('dashboard') }}">Go to dashboard</a>
                    @else
                        <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('register') }}">Start free 30-day trial</a>
                        <a class="lp-cta-login" href="{{ route('login') }}">Already registered? Login</a>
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
                <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
                    <span class="lp-brand-mark" aria-hidden="true">M</span>
                    <span>{{ config('app.name') }}</span>
                </a>
                <p class="lp-footer-tag">GST billing, udhari ledger and WhatsApp reminders for small businesses.</p>
            </div>

            <nav class="lp-footer-nav" aria-label="Footer">
                <a href="#features">Features</a>
                <a href="#modules">Modules</a>
                <a href="#how">How it works</a>
                @guest
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">Register</a>
                @endguest
                @auth
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                @endauth
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" @if (app()->getLocale() === 'mr') aria-current="true" @endif><span lang="mr">मराठी</span></a>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" @if (app()->getLocale() === 'en') aria-current="true" @endif>English</a>
            </nav>
        </div>

        <div class="lp-footer-bottom">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</span>
            <span>Made for Maharashtra small businesses &bull; <span lang="mr">मराठी</span> + English</span>
        </div>
    </div>
</footer>

</body>
</html>
