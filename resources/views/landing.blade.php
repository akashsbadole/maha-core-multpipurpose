<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MahaCore — Marathi-first GST billing, udhari ledger, WhatsApp reminders, PDF bills and staff roles for Maharashtra small businesses. Start free for 30 days.">
    <title>{{ config('app.name') }} — GST Billing, Udhari Ledger &amp; WhatsApp Reminders</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
        $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">Skip to main content</a>

<header class="lp-header" x-data="{ open: false }">
    <div class="lp-container lp-header-inner">
        <a class="lp-brand" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
            <span class="lp-brand-mark" aria-hidden="true">M</span>
            <span>{{ config('app.name') }}</span>
        </a>

        <nav class="lp-nav-links" aria-label="Primary">
            <a href="#features">Features</a>
            <a href="#modules">Modules</a>
            <a href="#how">How it works</a>
            <a href="#faq">FAQ</a>
        </nav>

        <div class="lp-header-actions">
            <span class="lp-lang" aria-label="Language">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ app()->getLocale() === 'mr' ? 'lp-lang-active' : '' }}" @if (app()->getLocale() === 'mr') aria-current="true" @endif>मराठी</a>
                <span class="lp-lang-sep" aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'lp-lang-active' : '' }}" @if (app()->getLocale() === 'en') aria-current="true" @endif>English</a>
            </span>
            @auth
                @if (auth()->user()->isSuperAdmin())
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('admin.dashboard') }}">Admin panel</a>
                @else
                    <a class="btn lp-btn lp-btn-primary" href="{{ route('dashboard') }}">Dashboard</a>
                @endif
            @else
                <a class="btn lp-btn lp-btn-ghost" href="{{ route('login') }}">Login</a>
                <a class="btn lp-btn lp-btn-primary" href="{{ route('register') }}">Start free</a>
            @endauth
            <button type="button" class="lp-menu-btn" @click="open = !open" :aria-expanded="open.toString()" aria-controls="lp-mobile-nav" aria-label="Menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </div>
    <div class="lp-mobile-panel" id="lp-mobile-nav">
        <nav aria-label="Mobile" x-show="open" x-cloak @click.outside="open = false">
            <a href="#features" @click="open = false">Features</a>
            <a href="#modules" @click="open = false">Modules</a>
            <a href="#how" @click="open = false">How it works</a>
            <a href="#faq" @click="open = false">FAQ</a>
            <span class="lp-mobile-lang">
                <a href="{{ route('lang.switch', 'mr') }}" lang="mr" class="{{ app()->getLocale() === 'mr' ? 'lp-lang-active' : '' }}">मराठी</a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'lp-lang-active' : '' }}">English</a>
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
                    Marathi-first &bull; <span lang="mr">मराठीतून वापरा</span>
                </span>
                <h1>GST billing, udhari ledger &amp; <span class="lp-gradient">WhatsApp reminders</span> — built for Maharashtra businesses</h1>
                <p class="lp-hero-mr" lang="mr">जीएसटी बिल, उधारी खाते आणि WhatsApp आठवण — मराठीत सोपं, रोजच्या व्यवहारासाठी तयार.</p>
                <p class="lp-hero-sub">Create a proper GST invoice, record the payment, and watch the party ledger update itself — payments settle the oldest bill first. Then send the bill on WhatsApp with one tap, or let daily reminders chase the udhari for you.</p>

                <div class="lp-hero-ctas">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('admin.dashboard') }}">Admin panel</a>
                        @else
                            <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('dashboard') }}">Go to dashboard</a>
                        @endif
                    @else
                        <a class="btn lp-btn lp-btn-lg lp-btn-primary" href="{{ route('register') }}">Start free 30-day trial</a>
                        <a class="btn lp-btn lp-btn-lg secondary" href="{{ route('login') }}">Login</a>
                    @endauth
                </div>

                <ul class="lp-trust">
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        Mobile-number login
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        No card needed for the trial
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        Marathi + English UI
                    </li>
                    <li>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>
                        Signed 7-day bill links
                    </li>
                </ul>

                <p class="lp-hero-types">Built for <strong>kirana &amp; retail shops</strong> <span aria-hidden="true">·</span> Housing societies <span aria-hidden="true">·</span> Medical stores <span aria-hidden="true">·</span> Clinics</p>
            </div>

            <div class="lp-hero-demo" x-data="{ step: 1 }">
                <ol class="lp-steps-nav" aria-label="How a bill becomes a collection">
                    <li><button type="button" @click="step = 1" :aria-current="step === 1 && 'step'" :class="step === 1 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">1</span> GST bill</button></li>
                    <li><button type="button" @click="step = 2" :aria-current="step === 2 && 'step'" :class="step === 2 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">2</span> Payment settles it</button></li>
                    <li><button type="button" @click="step = 3" :aria-current="step === 3 && 'step'" :class="step === 3 && 'is-active'"><span class="lp-steps-nav-num" aria-hidden="true">3</span> WhatsApp &amp; PDF</button></li>
                </ol>

                <div class="lp-window-wrap">
                    <div class="lp-window">
                        <div class="lp-window-bar" aria-hidden="true">
                            <span class="lp-window-dots"><i></i><i></i><i></i></span>
                            <span class="lp-window-url">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                {{ config('app.name') }} · Dashboard
                            </span>
                            <span class="lp-window-spacer"></span>
                        </div>

                        <div class="lp-demo-panels">
                            {{-- Step 1: the invoice --}}
                            <div class="lp-mock" role="img" aria-label="Sample GST invoice INV/2026-27/0001 for a total of 1,071 rupees" x-show="step === 1" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">GST Invoice</p>
                                        <p class="lp-mock-invno">INV/2026-27/0001</p>
                                        <p class="lp-mock-shop">Mehta Kirana &mdash; Pune</p>
                                    </div>
                                    <span class="badge unpaid">Unpaid</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>गहू पीठ &middot; Atta 10 kg <span class="lp-mock-muted">&times; 1</span></span>
                                    <span class="lp-mock-amt">&#8377;540.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>Refined oil 1 L <span class="lp-mock-muted">&times; 2</span></span>
                                    <span class="lp-mock-amt">&#8377;360.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>साखर &middot; Sugar 5 kg <span class="lp-mock-muted">&times; 1</span></span>
                                    <span class="lp-mock-amt">&#8377;120.00</span>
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
                                <p class="lp-mock-foot-note">Proper tax invoice, with a clear CGST/SGST breakup — ready to print or share as a PDF.</p>
                            </div>

                            {{-- Step 2: the payment --}}
                            <div class="lp-mock" x-show="step === 2" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">Payment recorded</p>
                                        <p class="lp-mock-invno">&#8377;1,071.00 via UPI</p>
                                        <p class="lp-mock-shop">Allocated to the oldest bill first</p>
                                    </div>
                                    <span class="badge paid">Paid</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>INV/2026-27/0001 &middot; Mehta Kirana</span>
                                    <span class="lp-mock-amt">&#8377;1,071.00</span>
                                </div>
                                <div class="lp-mock-row">
                                    <span>Balance after payment</span>
                                    <span class="lp-mock-amt">&#8377;0.00</span>
                                </div>
                                <p class="lp-mock-foot-note">Cash, UPI, bank or cheque — every payment settles the oldest bill first, so the khata always shows what is really left. Anything extra stays as advance for the next bill.</p>
                                <div class="lp-mock-foot">
                                    <span class="badge paid">Paid via UPI</span>
                                </div>
                            </div>

                            {{-- Step 3: WhatsApp + PDF --}}
                            <div class="lp-mock" x-show="step === 3" x-cloak>
                                <div class="lp-mock-head">
                                    <div>
                                        <p class="lp-mock-title">Sent on WhatsApp</p>
                                        <p class="lp-mock-invno" lang="mr">बिल पाठवले</p>
                                        <p class="lp-mock-shop">Signed link, valid 7 days — no login needed</p>
                                    </div>
                                    <span class="badge paid">Paid</span>
                                </div>
                                <div class="lp-chat" aria-hidden="true">
                                    <p lang="mr">नमस्कार, आपले बिल तयार आहे. पाहण्यासाठी येथे क्लिक करा:</p>
                                    <p class="lp-chat-link">…/s/invoice/…</p>
                                </div>
                                <p class="lp-mock-foot-note">The same signed link opens the PDF bill or a full account statement — Marathi-shaped, with correct conjuncts and the &#8377; symbol.</p>
                                <div class="lp-mock-foot">
                                    <span class="badge">WhatsApp reminder sent</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lp-chip lp-chip-1" aria-hidden="true">
                        <span class="lp-chip-icon lp-chip-icon--indigo">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        </span>
                        <span><strong>&#8377;18,450</strong><span class="lp-chip-sub">Collections today · sample</span></span>
                    </div>
                    <div class="lp-chip lp-chip-2" aria-hidden="true">
                        <span class="lp-chip-icon lp-chip-icon--green">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/></svg>
                        </span>
                        <span><strong>&#8377;6,200 recovered</strong><span class="lp-chip-sub">Udhari via WhatsApp · sample</span></span>
                    </div>
                </div>

                <p class="lp-demo-caption">A sample bill, from invoice to collection.</p>
            </div>
        </div>
    </section>

    {{-- Features: bento grid --}}
    <section class="lp-section" id="features">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">Features</span>
                <h2>Everything you need to bill, track and collect</h2>
                <p>One simple core for invoices, payments and reminders — no spreadsheets, no registers lost under the counter.</p>
            </div>

            <div class="lp-bento">
                <article class="lp-bcard lp-bcard--wide lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--indigo" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2h12v20l-2-1.4L14 22l-2-1.4L10 22l-2-1.4L6 22z"/><path d="M9 7h6M9 11h6M9 15h4"/></svg>
                    </span>
                    <h3>GST invoicing &amp; PDF bills</h3>
                    <p>Proper tax invoices like INV/2026-27/0001 with a clear CGST/SGST breakup — GST-inclusive (MRP) or exclusive rates — ready to print or share as a PDF. PDF bills &amp; account statements are Marathi-shaped, with correct conjuncts and the &#8377; symbol.</p>
                    <div class="lp-mini-invoice" aria-hidden="true">
                        <div class="lp-mini-row"><span>Atta 10 kg × 1</span><span>₹540.00</span></div>
                        <div class="lp-mini-row"><span>Refined oil × 2</span><span>₹360.00</span></div>
                        <div class="lp-mini-row lp-mini-tax"><span>CGST + SGST 5%</span><span>₹51.00</span></div>
                        <div class="lp-mini-row lp-mini-total"><span>Total</span><span>₹1,071.00</span></div>
                    </div>
                </article>

                <article class="lp-bcard lp-bcard--tall lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--green" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.5 8.5 0 0 1-12.4 7.5L3 21l2-5.6A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.8 9.4c.5 2.6 3.6 5 6.2 5.7l1.5-2-2.9-1.4-1.3 1a7.2 7.2 0 0 1-2-2.3l1-1.3-1.4-2.9-2 2.1c-.3.3-.3.7-.1 1.1z"/></svg>
                    </span>
                    <h3>WhatsApp reminders</h3>
                    <p>One-tap reminders on WhatsApp, plus automatic daily reminders when you add WhatsApp Cloud API credentials. Customers open a signed 7-day link to view or download the PDF bill — no login needed.</p>
                    <div class="lp-mini-chat" aria-hidden="true">
                        <p lang="mr">नमस्कार, आपली ₹1,071 ची रक्कम येणे बाकी आहे.</p>
                        <span class="lp-mini-chat-time">10:00 AM ✓✓</span>
                    </div>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--amber" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/><path d="M8.5 7H16M8.5 11H13"/></svg>
                    </span>
                    <h3>Ledger &amp; udhari</h3>
                    <p>A party-wise khata for every customer. Each payment — cash, UPI, bank or cheque — is allocated to the oldest bill first, so the outstanding balance is always clear.</p>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--indigo" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                    </span>
                    <h3>Owner daily summary</h3>
                    <p>Today&rsquo;s sales, collections by cash, UPI, bank or cheque, and outstanding udhari in one glanceable summary — view any past date too.</p>
                    <div class="lp-mini-bars" aria-hidden="true">
                        <span style="height:38%"></span><span style="height:62%"></span><span style="height:45%"></span><span style="height:78%"></span><span style="height:58%"></span><span style="height:92%"></span><span style="height:70%"></span>
                    </div>
                </article>

                <article class="lp-bcard lp-bcard--wide lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--violet" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </span>
                    <h3>Corrections without breaking the khata</h3>
                    <p>Edit unpaid bills, and fix a payment&rsquo;s amount, method or date — its allocations are reversed and reallocated automatically. Advances apply to the next bill, and opening balances lock once transactions begin.</p>
                </article>

                <article class="lp-bcard lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-bicon lp-bicon--cyan" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </span>
                    <h3>Staff, roles &amp; permissions</h3>
                    <p>Owner-managed staff logins with owner, staff and viewer roles, plus per-user permission toggles. Business settings built in: GSTIN validated for format and checksum, invoice prefix with financial-year numbering, and GST slabs from 0% to 28% as CGST/SGST.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- Modules: business-type switcher --}}
    <section class="lp-section lp-section-alt" id="modules">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">Modules</span>
                <h2>One core, a module for your kind of business</h2>
                <p>Start with the billing and ledger core, then switch on the module that matches how you actually work. Pick your business type:</p>
            </div>

            <div class="lp-tabs" x-data="{ tab: 'retail', tabs: ['retail', 'society', 'pharmacy', 'clinic', 'core'], move(d) { let i = (this.tabs.indexOf(this.tab) + d + this.tabs.length) % this.tabs.length; this.tab = this.tabs[i]; this.$nextTick(() => { const b = document.getElementById('tab-' + this.tab); if (b) b.focus(); }); } }">
                <div class="lp-tablist" role="tablist" aria-label="Business type">
                    <button type="button" role="tab" id="tab-retail" aria-controls="panel-retail" :aria-selected="(tab === 'retail').toString()" :tabindex="tab === 'retail' ? 0 : -1" @click="tab = 'retail'" @keydown.arrow-right="tab = 'retail'; move(1)" @keydown.arrow-left="tab = 'retail'; move(-1)" @keydown.home.prevent="tab = 'retail'" @keydown.end.prevent="tab = 'core'">Shop</button>
                    <button type="button" role="tab" id="tab-society" aria-controls="panel-society" :aria-selected="(tab === 'society').toString()" :tabindex="tab === 'society' ? 0 : -1" @click="tab = 'society'" @keydown.arrow-right="tab = 'society'; move(1)" @keydown.arrow-left="tab = 'society'; move(-1)" @keydown.home.prevent="tab = 'retail'" @keydown.end.prevent="tab = 'core'">Society</button>
                    <button type="button" role="tab" id="tab-pharmacy" aria-controls="panel-pharmacy" :aria-selected="(tab === 'pharmacy').toString()" :tabindex="tab === 'pharmacy' ? 0 : -1" @click="tab = 'pharmacy'" @keydown.arrow-right="tab = 'pharmacy'; move(1)" @keydown.arrow-left="tab = 'pharmacy'; move(-1)" @keydown.home.prevent="tab = 'retail'" @keydown.end.prevent="tab = 'core'">Medical store</button>
                    <button type="button" role="tab" id="tab-clinic" aria-controls="panel-clinic" :aria-selected="(tab === 'clinic').toString()" :tabindex="tab === 'clinic' ? 0 : -1" @click="tab = 'clinic'" @keydown.arrow-right="tab = 'clinic'; move(1)" @keydown.arrow-left="tab = 'clinic'; move(-1)" @keydown.home.prevent="tab = 'retail'" @keydown.end.prevent="tab = 'core'">Clinic</button>
                    <button type="button" role="tab" id="tab-core" aria-controls="panel-core" :aria-selected="(tab === 'core').toString()" :tabindex="tab === 'core' ? 0 : -1" @click="tab = 'core'" @keydown.arrow-right="tab = 'core'; move(1)" @keydown.arrow-left="tab = 'core'; move(-1)" @keydown.home.prevent="tab = 'retail'" @keydown.end.prevent="tab = 'core'">Core only</button>
                </div>

                <div class="lp-tabpanels">
                    <article class="lp-panel" role="tabpanel" id="panel-retail" aria-labelledby="tab-retail" tabindex="0" x-show="tab === 'retail'" x-cloak>
                        <span class="lp-module-tag">Retail</span>
                        <span class="lp-module-label" lang="mr">दुकान / व्यापार</span>
                        <h3>Shop</h3>
                        <p>Fast counter billing with an udhari khata for regulars — bills, payments and WhatsApp reminders in one flow.</p>
                        <ul>
                            <li>Fast counter bill with a live total</li>
                            <li>New customer created right on the bill</li>
                            <li>Pay now, the rest stays udhari</li>
                            <li>Item catalogue with rates and GST</li>
                            <li>Collections with ageing buckets (0&ndash;30 / 31&ndash;60 / 61&ndash;90 / 90+ days) and promise-to-pay dates</li>
                        </ul>
                    </article>

                    <article class="lp-panel" role="tabpanel" id="panel-society" aria-labelledby="tab-society" tabindex="0" x-show="tab === 'society'" x-cloak>
                        <span class="lp-module-tag">Housing Society</span>
                        <span class="lp-module-label" lang="mr">गृहनिर्माण सोसायटी</span>
                        <h3>Society</h3>
                        <p>Flats and members, monthly maintenance bills, plus complaints and notices for the committee to track.</p>
                        <ul>
                            <li>Flats, with CSV or Excel-tab import</li>
                            <li>Fixed or per-sq-ft charge heads</li>
                            <li>One-tap monthly billing that never double-bills</li>
                            <li>Complaints tracking</li>
                            <li>Notices to pin, print and share on WhatsApp</li>
                        </ul>
                    </article>

                    <article class="lp-panel" role="tabpanel" id="panel-pharmacy" aria-labelledby="tab-pharmacy" tabindex="0" x-show="tab === 'pharmacy'" x-cloak>
                        <span class="lp-module-tag">Pharmacy</span>
                        <span class="lp-module-label" lang="mr">मेडिकल स्टोअर</span>
                        <h3>Medical store</h3>
                        <p>Batch-wise stock sold FEFO, expiry alerts before medicines go bad, and refill reminders for regular patients.</p>
                        <ul>
                            <li>FEFO batch allocation — first-expiry, first-out</li>
                            <li>MRP-inclusive pricing, so the bill total matches MRP</li>
                            <li>Expired, near-expiry and low-stock alerts</li>
                            <li>Refill reminders for regular customers</li>
                            <li>Batch corrections and sales history</li>
                        </ul>
                    </article>

                    <article class="lp-panel" role="tabpanel" id="panel-clinic" aria-labelledby="tab-clinic" tabindex="0" x-show="tab === 'clinic'" x-cloak>
                        <span class="lp-module-tag">Clinic</span>
                        <span class="lp-module-label" lang="mr">दवाखाना</span>
                        <h3>Clinic</h3>
                        <p>Patient queue tokens for the day&rsquo;s OPD, visit records and prescriptions, with follow-up reminders on WhatsApp.</p>
                        <ul>
                            <li>Token queue that restarts daily</li>
                            <li>Arrived / no-show tracking</li>
                            <li>Consultations with printable prescriptions</li>
                            <li>Patient history with allergies shown up front</li>
                            <li>Follow-up reminders, and fees by cash, UPI or pay-later</li>
                        </ul>
                    </article>

                    <article class="lp-panel" role="tabpanel" id="panel-core" aria-labelledby="tab-core" tabindex="0" x-show="tab === 'core'" x-cloak>
                        <span class="lp-module-tag">General / Core</span>
                        <span class="lp-module-label" lang="mr">इतर</span>
                        <h3>Core only</h3>
                        <p>Just the essentials for any business — GST invoicing, parties, payments, PDF bills, staff logins and settings.</p>
                        <ul>
                            <li>Parties and payments with allocation</li>
                            <li>Invoice search, unpaid-bill edit and void</li>
                            <li>Daily summary for any past date</li>
                            <li>Reminders log</li>
                            <li>PDF bills and account statements</li>
                        </ul>
                    </article>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="lp-section" id="how">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">How it works</span>
                <h2>Up and running in three steps</h2>
                <p>From registration to collection — most businesses send their first bill the same day.</p>
            </div>

            <div class="lp-steps">
                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">1</span>
                    <h3>Register with your mobile number</h3>
                    <p>Start your 30-day free trial, pick your business type, and set up in minutes — in Marathi or English.</p>
                </article>

                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">2</span>
                    <h3>Create a GST bill or khata entry</h3>
                    <p>Add the party, make the invoice, and the ledger tracks what is paid and what is still udhari. Mistakes on unpaid bills and payments can be corrected without breaking the khata.</p>
                </article>

                <article class="lp-step lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <span class="lp-step-num" aria-hidden="true">3</span>
                    <h3>Remind on WhatsApp &amp; collect</h3>
                    <p>Send signed PDF bill and statement links on WhatsApp. When they pay, the oldest bill settles first — automatically.</p>
                </article>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="lp-section lp-section-alt" id="faq">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <span class="lp-section-eyebrow">FAQ</span>
                <h2>Questions, answered straight</h2>
            </div>

            <div class="lp-faq">
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>What do I need to start? <span lang="mr">सुरुवातीसाठी काय लागेल?</span></summary>
                    <p>Just a mobile number — you login with it, and the 30-day trial needs no card. Pick your business type at registration (shop, society, medical store, clinic, or general), and the matching module switches on.</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>Does it work in Marathi? <span lang="mr">मराठीत चालते का?</span></summary>
                    <p>Yes. The whole interface is available in Marathi and English (switch anytime from the header), and PDF bills and statements are printed in properly shaped Marathi with the &#8377; symbol — conjuncts and matras included.</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>How do WhatsApp reminders work? <span lang="mr">WhatsApp आठवणी कशा काम करतात?</span></summary>
                    <p>One tap opens WhatsApp to the customer with a Marathi message and a signed 7-day link to the PDF bill — no setup and no API cost. If you add WhatsApp Cloud API credentials in Settings, daily reminders can also go automatically.</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>What if I make a mistake on a bill? <span lang="mr">बिलात चूक झाल्यास?</span></summary>
                    <p>Unpaid bills can be edited freely (the bill number never changes), and a payment&rsquo;s amount, method or date can be corrected — its allocations are reversed and reallocated oldest-first, so the khata stays right. Once an invoice is paid, only its due date and notes can change.</p>
                </details>
                <details class="lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                    <summary>Can my staff login too? <span lang="mr">कर्मचाऱ्यांना लॉगिन मिळते का?</span></summary>
                    <p>Yes. The owner adds staff logins on mobile numbers, with owner, staff and read-only viewer roles and per-person permission toggles. Staff can do everyday billing work but cannot open settings or staff pages unless you allow it, and everyone can change their own password.</p>
                </details>
            </div>
        </div>
    </section>

    {{-- CTA --}}
    <section class="lp-section">
        <div class="lp-container">
            <div class="lp-cta-band lp-reveal" x-intersect.once="$el.classList.add('is-in')">
                <h2>Try free for 30 days</h2>
                <p><span lang="mr">आजच सुरू करा</span> — no card needed, mobile-number login, and a full Marathi + English interface for your whole team.</p>
                <div class="lp-cta-actions">
                    @auth
                        @if (auth()->user()->isSuperAdmin())
                            <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('admin.dashboard') }}">Admin panel</a>
                        @else
                            <a class="btn lp-btn lp-btn-lg lp-btn-white" href="{{ route('dashboard') }}">Go to dashboard</a>
                        @endif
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
                <a href="#faq">FAQ</a>
                @guest
                    <a href="{{ route('login') }}">Login</a>
                    <a href="{{ route('register') }}">Register</a>
                @endguest
                @auth
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}">Admin panel</a>
                    @else
                        <a href="{{ route('dashboard') }}">Dashboard</a>
                    @endif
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
</body>
</html>
