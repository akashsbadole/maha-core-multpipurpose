<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $tenant->name }} {{ __('catalogue.title') }}</title>
@php
    $cssV = @filemtime(public_path('css/app.css')) ?: 1;
    $lpV = @filemtime(public_path('css/landing.css')) ?: 1;
    $theme = in_array($tenant->catalog_theme ?? 'classic', ['classic','modern','minimal','bold','spotlight'], true) ? $tenant->catalog_theme : 'classic';
    $heroTitle = filled($tenant->catalog_hero_title) ? $tenant->catalog_hero_title : $tenant->name;
    $tagline = $tenant->catalog_tagline ?: ($tenant->address ?: __('catalogue.default_tagline'));
    $about = $tenant->catalog_about;
    $contactEmail = $tenant->catalog_contact_email;
    $whatsapp = preg_replace('/\D+/', '', (string) ($tenant->catalog_whatsapp ?? ''));
    $address = $tenant->catalog_address ?: $tenant->address;
    $mapUrl = $tenant->catalog_map_embed_url;
    $cta = $tenant->catalog_cta_label ?: __('catalogue.enquire');
    $showPrices = (bool) ($tenant->catalog_show_prices ?? true);
    $phone = $tenant->phone;
    $isClinic = ($tenant->business_type ?? null) === 'clinic';
    $departments = $departments ?? collect();
    $doctors = $doctors ?? collect();
    $clinicServices = $clinicServices ?? collect();
    $heroEntry = $entries->firstWhere('photo_path', '!=', null);
    $heroDoctor = $isClinic ? $doctors->firstWhere('photo_path', '!=', null) : null;
    $heroPhotoUrl = null;
    if ($theme === 'spotlight') {
        if ($isClinic && $heroDoctor) {
            $heroPhotoUrl = route('catalogue.public.doctor-photo', [$tenant->slug, $heroDoctor->id]);
        } elseif ($heroEntry) {
            $heroPhotoUrl = route('catalogue.public.photo', [$tenant->slug, $heroEntry->id]);
        } elseif ($heroDoctor) {
            $heroPhotoUrl = route('catalogue.public.doctor-photo', [$tenant->slug, $heroDoctor->id]);
        }
    }
@endphp
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
<style>
    .cat-wrap{max-width:1120px;margin:0 auto;padding:1rem}
    .cat-hero{border-radius:20px;padding:2rem 1.25rem;margin:1rem 0}
    .cat-hero h1{margin:0 0 .5rem;font-size:clamp(1.8rem,4vw,3rem);line-height:1.1}
    .cat-hero p{margin:.25rem 0;font-size:1.05rem}
    .cat-actions{display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1rem}
    .cat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem}
    .cat-card{border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;background:#fff}
    .cat-card-body{padding:1rem}
    .cat-card img{width:100%;height:220px;object-fit:cover;display:block;background:#f3f4f6}
    .cat-card img.cat-doctor-photo{object-position:top}
    .cat-badge{display:inline-block;padding:.25rem .6rem;border-radius:999px;font-size:.78rem;font-weight:700}
    .cat-section{margin:1.5rem 0}
    .cat-section h2{margin:0 0 .75rem;font-size:1.5rem}
    .cat-muted{color:#6b7280}
    .cat-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem}
    .cat-map iframe{width:100%;min-height:320px;border:0;border-radius:16px}
    .cat-contact-list{list-style:none;padding:0;margin:0;display:grid;gap:.6rem}
    .cat-contact-list li{padding:.75rem 1rem;border-radius:12px;background:#f8fafc;border:1px solid #e5e7eb}
    .cat-form input,.cat-form textarea{width:100%}
    /* themes */
    .theme-classic .cat-hero{background:linear-gradient(135deg,#eff6ff,#fff7ed);color:#1f2937;border:1px solid #dbeafe}
    .theme-classic .cat-badge{background:#dbeafe;color:#1d4ed8}
    .theme-modern{background:#0f172a;color:#e5e7eb}
    .theme-modern .cat-hero{background:linear-gradient(135deg,#1e293b,#0f172a);border:1px solid #334155}
    .theme-modern .cat-card{background:#111827;border-color:#334155;color:#e5e7eb}
    .theme-modern .cat-muted{color:#94a3b8}
    .theme-modern .cat-contact-list li{background:#111827;border-color:#334155}
    .theme-modern .card{background:#111827;color:#e5e7eb;border-color:#334155}
    .theme-modern input,.theme-modern textarea{background:#0f172a;color:#e5e7eb;border-color:#475569}
    .theme-modern .cat-badge{background:#334155;color:#93c5fd}
    .theme-minimal .cat-hero{background:#fff;border:1px solid #e5e7eb;padding:2.5rem 0;border-radius:0;border-left:0;border-right:0}
    .theme-minimal .cat-card{border-radius:8px;box-shadow:none}
    .theme-minimal .cat-badge{background:#f3f4f6;color:#374151}
    .theme-bold .cat-hero{background:linear-gradient(135deg,#7c3aed,#db2777);color:#fff}
    .theme-bold .cat-hero .cat-muted{color:#fce7f3}
    .theme-bold .cat-badge{background:#fef3c7;color:#92400e}
    .theme-bold .btn{border-radius:999px}
    .theme-spotlight .cat-hero{position:relative;overflow:hidden;background:#111827;color:#fff;min-height:280px;display:flex;align-items:end}
    .theme-spotlight .cat-hero-bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.45}
    .theme-spotlight .cat-hero-inner{position:relative;z-index:1}
    .theme-spotlight .cat-badge{background:rgba(255,255,255,.2);color:#fff}
    @media (max-width:640px){.cat-hero{padding:1.25rem 1rem}}
</style>
</head>
<body class="lp theme-{{ $theme }}">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@include('partials.calculator-header')
<main id="main-content" class="cat-wrap">
    @include('layouts._flash')

    <section class="cat-hero">
        @if($heroPhotoUrl)
            <img class="cat-hero-bg" src="{{ $heroPhotoUrl }}" alt="">
        @endif
        <div class="cat-hero-inner">
            <span class="cat-badge">{{ __('catalogue.theme_badge', ['theme' => __('catalogue.theme_short_'.$theme)]) }}</span>
            <h1>{{ $heroTitle }}</h1>
            <p class="{{ $theme === 'modern' ? '' : 'cat-muted' }}">{{ $tagline }}</p>
            @if($address)<p class="{{ $theme === 'modern' ? '' : 'cat-muted' }}">📍 {{ $address }}</p>@endif
            <div class="cat-actions">
                <a class="btn" href="#contact">{{ $cta }}</a>
                @if($whatsapp)<a class="btn secondary" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">{{ __('catalogue.whatsapp') }}</a>@endif
                @if($phone)<a class="btn secondary" href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ __('catalogue.call') }}</a>@endif
            </div>
        </div>
    </section>

    @if ($isClinic && $departments->isNotEmpty())
    <section class="cat-section" id="departments">
        <h2>{{ __('catalogue.departments_title') }}</h2>
        <p class="cat-muted" style="margin-top:-.25rem">{{ __('catalogue.departments_subtitle') }}</p>
        <div class="cat-grid">
            @foreach ($departments as $department)
            <article class="cat-card">
                <div class="cat-card-body">
                    <h3 style="margin:0 0 .25rem">{{ $department->name }}</h3>
                    @if ($department->description)
                        <p style="white-space:pre-wrap;margin:.5rem 0">{{ \Illuminate\Support\Str::limit($department->description, 220) }}</p>
                    @endif
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif

    @if ($isClinic && $doctors->isNotEmpty())
    <section class="cat-section" id="doctors">
        <h2>{{ __('catalogue.doctors_title') }}</h2>
        <p class="cat-muted" style="margin-top:-.25rem">{{ __('catalogue.doctors_subtitle') }}</p>
        <div class="cat-grid">
            @foreach ($doctors as $doctor)
            <article class="cat-card">
                @if ($doctor->photo_path)
                    <img class="cat-doctor-photo" src="{{ route('catalogue.public.doctor-photo', [$tenant->slug, $doctor->id]) }}" alt="{{ $doctor->name }}" loading="lazy">
                @endif
                <div class="cat-card-body">
                    <h3 style="margin:0 0 .25rem">{{ $doctor->name }}</h3>
                    @if ($doctor->specialization)<p class="cat-muted" style="margin:0 0 .35rem">{{ $doctor->specialization }}</p>@endif
                    @if ($doctor->department)<p style="margin:.25rem 0"><span class="cat-badge">{{ $doctor->department->name }}</span></p>@endif
                    @if ($doctor->qualification)<p style="margin:.35rem 0"><span class="cat-muted">{{ __('catalogue.qualification') }}:</span> {{ $doctor->qualification }}</p>@endif
                    @if ($doctor->experience_years)<p style="margin:.35rem 0"><span class="cat-muted">{{ __('catalogue.experience_years', ['years' => $doctor->experience_years]) }}</span></p>@endif
                    @if ($doctor->bio)<p style="white-space:pre-wrap;margin:.5rem 0">{{ \Illuminate\Support\Str::limit($doctor->bio, 220) }}</p>@endif
                    @if ($doctor->availability)<p style="margin:.35rem 0"><span class="cat-muted">{{ __('catalogue.availability') }}:</span> {{ $doctor->availability }}</p>@endif
                    @if ($showPrices && $doctor->consultation_fee_paise > 0)
                        <p style="margin:.5rem 0"><strong>{{ __('catalogue.consultation_fee') }}: @inr($doctor->consultation_fee_paise)</strong></p>
                    @endif
                    <div class="cat-actions">
                        <a class="btn" href="#contact">{{ $cta }}</a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif

    @if ($isClinic && $clinicServices->isNotEmpty())
    <section class="cat-section" id="services">
        <h2>{{ __('catalogue.services_title') }}</h2>
        <p class="cat-muted" style="margin-top:-.25rem">{{ __('catalogue.services_subtitle') }}</p>
        <div class="cat-grid">
            @foreach ($clinicServices as $service)
            <article class="cat-card">
                <div class="cat-card-body">
                    <h3 style="margin:0 0 .25rem">{{ $service->name }}</h3>
                    @if ($service->department)<p class="cat-muted" style="margin:0 0 .35rem">{{ $service->department->name }}</p>@endif
                    @if ($service->description)<p style="white-space:pre-wrap;margin:.5rem 0">{{ \Illuminate\Support\Str::limit($service->description, 220) }}</p>@endif
                    <p style="margin:.5rem 0">
                        @if ($showPrices)
                            <strong>@inr($service->price_paise)</strong>
                        @else
                            <strong>{{ __('catalogue.price_on_enquiry') }}</strong>
                        @endif
                    </p>
                    <div class="cat-actions">
                        <a class="btn" href="#contact">{{ $cta }}</a>
                    </div>
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @endif

    @if (! $isClinic || $entries->isNotEmpty())
    <section class="cat-section" id="catalogue">
        <h2>{{ __('catalogue.offerings_title') }}</h2>
        <p class="cat-muted" style="margin-top:-.25rem">{{ __('catalogue.offerings_subtitle') }}</p>
        <div class="cat-grid">
            @forelse ($entries as $e)
            <article class="cat-card" id="item-{{ $e->id }}">
                @if ($e->photo_path)
                    <img src="{{ route('catalogue.public.photo', [$tenant->slug, $e->id]) }}" alt="{{ $e->profile_name }}" loading="lazy">
                @endif
                <div class="cat-card-body">
                    <h3 style="margin:0 0 .25rem">{{ $e->profile_name }}</h3>
                    @if($e->company_name)<p class="cat-muted" style="margin:0 0 .5rem">{{ $e->company_name }}</p>@endif
                    @if ($e->description)<p style="white-space:pre-wrap;margin:.5rem 0">{{ \Illuminate\Support\Str::limit($e->description, 220) }}</p>@endif
                    <p style="margin:.5rem 0"><strong>{{ ($showPrices && $e->price_paise !== null) ? '₹'.number_format($e->price_paise / 100, 0) : __('catalogue.price_on_enquiry') }}</strong></p>
                    <div class="cat-actions">
                        <a class="btn" href="#enquire-{{ $e->id }}">{{ $cta }}</a>
                        @if ($e->url)<a class="btn secondary" href="{{ $e->url }}" target="_blank" rel="noopener">{{ __('catalogue.details') }}</a>@endif
                    </div>
                    <details style="margin-top:.75rem">
                        <summary style="cursor:pointer;font-weight:600">{{ __('catalogue.item_enquiry') }}</summary>
                        <form id="enquire-{{ $e->id }}" method="post" action="{{ route('catalogue.public.store', $tenant->slug) }}" class="cat-form" style="margin-top:.75rem">
                            @csrf
                            <input type="hidden" name="catalogue_entry_id" value="{{ $e->id }}">
                            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                            <label for="name-{{ $e->id }}">{{ __('catalogue.name') }}</label>
                            <input id="name-{{ $e->id }}" name="name" required maxlength="150" value="{{ old('name') }}">
                            <label for="phone-{{ $e->id }}">{{ __('catalogue.phone') }}</label>
                            <input id="phone-{{ $e->id }}" name="phone" required maxlength="20" value="{{ old('phone') }}">
                            <label for="message-{{ $e->id }}">{{ __('catalogue.message') }}</label>
                            <textarea id="message-{{ $e->id }}" name="message" rows="3" required maxlength="2000">{{ __('catalogue.item_enquiry_message', ['item' => $e->profile_name]) }}</textarea>
                            <div class="actions"><button class="btn">{{ __('catalogue.send_enquiry') }}</button></div>
                        </form>
                    </details>
                </div>
            </article>
            @empty
            <p class="cat-muted">{{ __('catalogue.nothing_entries') }}</p>
            @endforelse
        </div>
    </section>
    @endif

    @if($about)
    <section class="cat-section card" id="about">
        <h2>{{ __('catalogue.about_us') }}</h2>
        <p style="white-space:pre-wrap;margin:0">{{ $about }}</p>
    </section>
    @endif

    <section class="cat-section" id="contact">
        <h2>{{ __('catalogue.contact_us') }}</h2>
        <div class="cat-two">
            <div class="card">
                <h3 style="margin-top:0">{{ __('catalogue.get_in_touch') }}</h3>
                <ul class="cat-contact-list">
                    @if($address)<li><strong>{{ __('catalogue.address') }}</strong><div>{{ $address }}</div></li>@endif
                    @if($phone)<li><strong>{{ __('catalogue.contact_phone') }}</strong><div><a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a></div></li>@endif
                    @if($whatsapp)<li><strong>{{ __('catalogue.whatsapp') }}</strong><div><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener">+{{ $whatsapp }}</a></div></li>@endif
                    @if($contactEmail)<li><strong>{{ __('catalogue.contact_email') }}</strong><div><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></div></li>@endif
                    @if(!$address && !$phone && !$whatsapp && !$contactEmail)
                        <li class="cat-muted">{{ __('catalogue.contact_empty') }}</li>
                    @endif
                </ul>
            </div>
            <div class="card">
                <h3 style="margin-top:0">{{ __('catalogue.send_enquiry_title') }}</h3>
                <form method="post" action="{{ route('catalogue.public.store', $tenant->slug) }}" class="cat-form">
                    @csrf
                    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                    <label for="gname">{{ __('catalogue.name') }}</label>
                    <input id="gname" name="name" required maxlength="150" value="{{ old('name') }}">
                    <label for="gphone">{{ __('catalogue.phone') }}</label>
                    <input id="gphone" name="phone" required maxlength="20" value="{{ old('phone') }}">
                    <label for="gmessage">{{ __('catalogue.message') }}</label>
                    <textarea id="gmessage" name="message" rows="4" required maxlength="2000" placeholder="{{ __('catalogue.contact_placeholder') }}">{{ old('message') }}</textarea>
                    <div class="actions"><button class="btn">{{ __('catalogue.send_enquiry') }}</button></div>
                </form>
            </div>
        </div>
    </section>

    @if($mapUrl && str_starts_with($mapUrl, 'https://'))
    <section class="cat-section" id="location">
        <h2>{{ __('catalogue.location') }}</h2>
        <div class="cat-map card" style="padding:.5rem">
            <iframe src="{{ $mapUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="{{ __('catalogue.map_title') }}"></iframe>
        </div>
    </section>
    @endif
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
