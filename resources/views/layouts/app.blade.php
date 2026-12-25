<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <meta name="theme-color" content="#0f766e">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.ico') }}">
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
</head>
<body>
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@php
    $brandName = $tenant->name ?? config('app.name');
    $locale = app()->getLocale();
    $nextLocale = ['en' => 'mr', 'mr' => 'hi', 'hi' => 'en'][$locale] ?? 'mr';
    $currentUser = auth()->user();
    $homeIsDrivingSchool = $currentUser !== null
        && ($tenant->business_type ?? null) === 'driving_school'
        && in_array($currentUser->role, [\App\Models\User::ROLE_STAFF, \App\Models\User::ROLE_VIEWER], true);
    $homeUrl = $homeIsDrivingSchool ? route('driving-school.index') : route('dashboard');
@endphp
<div class="app-shell" x-data="{ side: false }">
    <aside class="app-sidebar" :class="side && 'is-open'">
      <a href="{{ $homeUrl }}">
        <span class="brand-block">
            <span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $brandName), 0, 1)) }}</span>
            <span class="brand-stack">
                <span class="brand">{{ $brandName }}</span>
                @if (($tenant->business_type ?? null))
                    <span class="brand-sub">{{ __('messages.type_' . $tenant->business_type) }}</span>
                @endif
            </span>
        </span>
    </a>
        <nav class="app-side-nav" aria-label="{{ __('messages.primary_nav') }}">
            <a class="app-side-link" href="{{ $homeUrl }}" @if (($homeIsDrivingSchool && request()->routeIs('driving-school.index')) || (! $homeIsDrivingSchool && request()->routeIs('dashboard'))) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                <span>{{ __('messages.nav_dashboard') }}</span>
            </a>
            @if (auth()->user()?->hasPermission('parties.view'))
            <a class="app-side-link" href="{{ route('parties.index') }}" @if (request()->routeIs('parties.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('messages.nav_parties') }}</span>
            </a>
            @endif
            @if (auth()->user()?->hasPermission('invoices.view'))
            <a class="app-side-link" href="{{ route('invoices.index') }}" @if (request()->routeIs('invoices.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/></svg>
                <span>{{ __('messages.nav_invoices') }}</span>
            </a>
            @endif
            @if (auth()->user()?->hasPermission('reminders.manage'))
            <a class="app-side-link" href="{{ route('reminders.index') }}" @if (request()->routeIs('reminders.index')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                <span>{{ __('messages.nav_reminders') }}</span>
            </a>
            @endif

            @if (($tenant->business_type ?? null) === 'society' && auth()->user()?->hasPermission('society.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('society.flats.index') }}" @if (request()->routeIs('society.flats.index')) aria-current="page" @endif>{{ __('society.flats_title') }}</a>
                <a class="app-side-link" href="{{ route('society.charges.index') }}" @if (request()->routeIs('society.charges.index')) aria-current="page" @endif>{{ __('society.charges_title') }}</a>
                <a class="app-side-link" href="{{ route('society.billing.index') }}" @if (request()->routeIs('society.billing.index')) aria-current="page" @endif>{{ __('society.billing_title') }}</a>
                <a class="app-side-link" href="{{ route('society.complaints.index') }}" @if (request()->routeIs('society.complaints.index')) aria-current="page" @endif>{{ __('society.complaints_title') }}</a>
                <a class="app-side-link" href="{{ route('society.notices.index') }}" @if (request()->routeIs('society.notices.index')) aria-current="page" @endif>{{ __('society.notices_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'pharmacy' && auth()->user()?->hasPermission('pharmacy.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('pharmacy.sale.create') }}" @if (request()->routeIs('pharmacy.sale.create')) aria-current="page" @endif><strong>{{ __('pharmacy.nav_sale') }}</strong></a>
                <a class="app-side-link" href="{{ route('pharmacy.sales.index') }}" @if (request()->routeIs('pharmacy.sales.index')) aria-current="page" @endif>{{ __('pharmacy.sales_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.products.index') }}" @if (request()->routeIs('pharmacy.products.index')) aria-current="page" @endif>{{ __('pharmacy.products_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.stock.index') }}" @if (request()->routeIs('pharmacy.stock.index')) aria-current="page" @endif>{{ __('pharmacy.stock_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.alerts.index') }}" @if (request()->routeIs('pharmacy.alerts.index')) aria-current="page" @endif>{{ __('pharmacy.alerts_title') }}</a>
                <a class="app-side-link" href="{{ route('pharmacy.refills.index') }}" @if (request()->routeIs('pharmacy.refills.index')) aria-current="page" @endif>{{ __('pharmacy.refills_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'retail' && auth()->user()?->hasPermission('retail.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('retail.bill.create') }}" @if (request()->routeIs('retail.bill.create')) aria-current="page" @endif><strong>{{ __('retail.nav_bill') }}</strong></a>
                <a class="app-side-link" href="{{ route('retail.bills.index') }}" @if (request()->routeIs('retail.bills.index')) aria-current="page" @endif>{{ __('retail.bills_title') }}</a>
                <a class="app-side-link" href="{{ route('retail.items.index') }}" @if (request()->routeIs('retail.items.index')) aria-current="page" @endif>{{ __('retail.items_title') }}</a>
                <a class="app-side-link" href="{{ route('retail.collections.index') }}" @if (request()->routeIs('retail.collections.index')) aria-current="page" @endif>{{ __('retail.collections_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'clinic' && auth()->user()?->hasPermission('clinic.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('clinic.today') }}" @if (request()->routeIs('clinic.today')) aria-current="page" @endif><strong>{{ __('clinic.nav_today') }}</strong></a>
                <a class="app-side-link" href="{{ route('clinic.patients.index') }}" @if (request()->routeIs('clinic.patients.*')) aria-current="page" @endif>{{ __('clinic.patients_title') }}</a>
                <a class="app-side-link" href="{{ route('clinic.doctors.index') }}" @if (request()->routeIs('clinic.doctors.*')) aria-current="page" @endif>{{ __('clinic.doctors_title') }}</a>
                <a class="app-side-link" href="{{ route('clinic.departments.index') }}" @if (request()->routeIs('clinic.departments.*')) aria-current="page" @endif>{{ __('clinic.departments_title') }}</a>
                <a class="app-side-link" href="{{ route('clinic.services.index') }}" @if (request()->routeIs('clinic.services.*')) aria-current="page" @endif>{{ __('clinic.services_title') }}</a>
                <a class="app-side-link" href="{{ route('clinic.reminders.index') }}" @if (request()->routeIs('clinic.reminders.index')) aria-current="page" @endif>{{ __('clinic.reminders_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'coaching' && auth()->user()?->hasPermission('coaching.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('coaching.batches.index') }}" @if (request()->routeIs('coaching.batches.*')) aria-current="page" @endif><strong>{{ __('coaching.batches_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('coaching.students.index') }}" @if (request()->routeIs('coaching.students.*')) aria-current="page" @endif>{{ __('coaching.students_title') }}</a>
                <a class="app-side-link" href="{{ route('coaching.attendance.index') }}" @if (request()->routeIs('coaching.attendance.*')) aria-current="page" @endif>{{ __('coaching.attendance_title') }}</a>
                <a class="app-side-link" href="{{ route('coaching.billing.index') }}" @if (request()->routeIs('coaching.billing.*')) aria-current="page" @endif>{{ __('coaching.billing_title') }}</a>
                <a class="app-side-link" href="{{ route('coaching.tests.index') }}" @if (request()->routeIs('coaching.tests.*')) aria-current="page" @endif>{{ __('coaching.tests_title') }}</a>
                <a class="app-side-link" href="{{ route('coaching.enquiries.index') }}" @if (request()->routeIs('coaching.enquiries.*')) aria-current="page" @endif>{{ __('coaching.enquiries_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'gym' && auth()->user()?->hasPermission('gym.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('gym.memberships.index') }}" @if (request()->routeIs('gym.memberships.index')) aria-current="page" @endif><strong>{{ __('gym.members_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('gym.plans.index') }}" @if (request()->routeIs('gym.plans.*')) aria-current="page" @endif>{{ __('gym.plans_title') }}</a>
                <a class="app-side-link" href="{{ route('gym.checkin.page') }}" @if (request()->routeIs('gym.checkin.*')) aria-current="page" @endif>{{ __('gym.checkin_title') }}</a>
                <a class="app-side-link" href="{{ route('gym.memberships.lists') }}" @if (request()->routeIs('gym.memberships.lists')) aria-current="page" @endif>{{ __('gym.expiring_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'driving_school' && auth()->user()?->hasAnyPermission('driving_school.view', 'driving_school.operate', 'driving_school.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('driving-school.index') }}" @if (request()->routeIs('driving-school.index')) aria-current="page" @endif><strong>{{ __('driving_school.dashboard') }}</strong></a>
                @if (auth()->user()?->hasAnyPermission('driving_school.operate', 'driving_school.manage'))
                <a class="app-side-link" href="{{ route('driving-school.students.index') }}" @if (request()->routeIs('driving-school.students.*')) aria-current="page" @endif>{{ __('driving_school.students') }}</a>
                @endif
                @if (auth()->user()?->hasPermission('driving_school.manage'))
                <a class="app-side-link" href="{{ route('driving-school.courses.index') }}" @if (request()->routeIs('driving-school.courses.*')) aria-current="page" @endif>{{ __('driving_school.courses') }}</a>
                @endif
                <a class="app-side-link" href="{{ route('driving-school.lessons.index') }}" @if (request()->routeIs('driving-school.lessons.*')) aria-current="page" @endif>{{ __('driving_school.lessons') }}</a>
                @if (auth()->user()?->hasPermission('driving_school.manage'))
                <a class="app-side-link" href="{{ route('driving-school.instructors.index') }}" @if (request()->routeIs('driving-school.instructors.*')) aria-current="page" @endif>{{ __('driving_school.instructors') }}</a>
                <a class="app-side-link" href="{{ route('driving-school.vehicles.index') }}" @if (request()->routeIs('driving-school.vehicles.*')) aria-current="page" @endif>{{ __('driving_school.vehicles') }}</a>
                @endif
            @endif
            @if (($tenant->business_type ?? null) === 'events' && auth()->user()?->hasPermission('events.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('events.calendar') }}" @if (request()->routeIs('events.calendar')) aria-current="page" @endif><strong>{{ __('events.calendar_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('events.bookings.index') }}" @if (request()->routeIs('events.bookings.*')) aria-current="page" @endif>{{ __('events.bookings_title') }}</a>
                <a class="app-side-link" href="{{ route('events.resources.index') }}" @if (request()->routeIs('events.resources.*')) aria-current="page" @endif>{{ __('events.resources_title') }}</a>
                <a class="app-side-link" href="{{ route('events.auspicious.index') }}" @if (request()->routeIs('events.auspicious.*')) aria-current="page" @endif>{{ __('events.auspicious_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'tailor' && auth()->user()?->hasPermission('tailor.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('tailor.orders.index') }}" @if (request()->routeIs('tailor.orders.*')) aria-current="page" @endif><strong>{{ __('tailor.orders_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('tailor.profiles.index') }}" @if (request()->routeIs('tailor.profiles.*')) aria-current="page" @endif>{{ __('tailor.profiles_title') }}</a>
                <a class="app-side-link" href="{{ route('tailor.workers.index') }}" @if (request()->routeIs('tailor.workers.*')) aria-current="page" @endif>{{ __('tailor.workers_title') }}</a>
                <a class="app-side-link" href="{{ route('tailor.wages.index') }}" @if (request()->routeIs('tailor.wages.*')) aria-current="page" @endif>{{ __('tailor.wages_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'salon' && auth()->user()?->hasPermission('salon.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('salon.board') }}" @if (request()->routeIs('salon.board')) aria-current="page" @endif><strong>{{ __('salon.board_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('salon.customers.index') }}" @if (request()->routeIs('salon.customers.*')) aria-current="page" @endif>{{ __('salon.customers_title') }}</a>
                <a class="app-side-link" href="{{ route('salon.services.index') }}" @if (request()->routeIs('salon.services.*')) aria-current="page" @endif>{{ __('salon.services_title') }}</a>
                <a class="app-side-link" href="{{ route('salon.packages.index') }}" @if (request()->routeIs('salon.packages.*')) aria-current="page" @endif>{{ __('salon.packages_title') }}</a>
                <a class="app-side-link" href="{{ route('salon.jobcards.index') }}" @if (request()->routeIs('salon.jobcards.*')) aria-current="page" @endif>{{ __('salon.jobcards_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'agri' && auth()->user()?->hasPermission('agri.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('agri.sales.index') }}" @if (request()->routeIs('agri.sales.*')) aria-current="page" @endif><strong>{{ __('agri.sales_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('agri.farmers.index') }}" @if (request()->routeIs('agri.farmers.*')) aria-current="page" @endif>{{ __('agri.farmers_title') }}</a>
                <a class="app-side-link" href="{{ route('agri.products.index') }}" @if (request()->routeIs('agri.products.*')) aria-current="page" @endif>{{ __('agri.products_title') }}</a>
                <a class="app-side-link" href="{{ route('agri.seasons.index') }}" @if (request()->routeIs('agri.seasons.*')) aria-current="page" @endif>{{ __('agri.seasons_title') }}</a>
                <a class="app-side-link" href="{{ route('agri.village') }}" @if (request()->routeIs('agri.village')) aria-current="page" @endif>{{ __('agri.village_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'dairy' && auth()->user()?->hasPermission('dairy.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('dairy.collections.index') }}" @if (request()->routeIs('dairy.collections.*')) aria-current="page" @endif><strong>{{ __('dairy.collections_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('dairy.farmers.index') }}" @if (request()->routeIs('dairy.farmers.*')) aria-current="page" @endif>{{ __('dairy.farmers_title') }}</a>
                <a class="app-side-link" href="{{ route('dairy.rates.index') }}" @if (request()->routeIs('dairy.rates.*')) aria-current="page" @endif>{{ __('dairy.rates_title') }}</a>
                <a class="app-side-link" href="{{ route('dairy.cycles.index') }}" @if (request()->routeIs('dairy.cycles.*')) aria-current="page" @endif>{{ __('dairy.cycles_title') }}</a>
                <a class="app-side-link" href="{{ route('dairy.produce.index') }}" @if (request()->routeIs('dairy.produce.*')) aria-current="page" @endif>{{ __('dairy.produce_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'transport' && auth()->user()?->hasPermission('transport.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('transport.board') }}" @if (request()->routeIs('transport.board')) aria-current="page" @endif><strong>{{ __('transport.board_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('transport.lrs.index') }}" @if (request()->routeIs('transport.lrs.*')) aria-current="page" @endif>{{ __('transport.lrs_title') }}</a>
                <a class="app-side-link" href="{{ route('transport.trips.index') }}" @if (request()->routeIs('transport.trips.*')) aria-current="page" @endif>{{ __('transport.trips_title') }}</a>
                <a class="app-side-link" href="{{ route('transport.pending.index') }}" @if (request()->routeIs('transport.pending.*')) aria-current="page" @endif>{{ __('transport.pending_title') }}</a>
                <a class="app-side-link" href="{{ route('transport.vehicles.index') }}" @if (request()->routeIs('transport.vehicles.*')) aria-current="page" @endif>{{ __('transport.vehicles_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'builder' && auth()->user()?->hasPermission('builder.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('builder.projects.index') }}" @if (request()->routeIs('builder.projects.*')) aria-current="page" @endif><strong>{{ __('builder.projects_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('builder.labour.attendance') }}" @if (request()->routeIs('builder.labour.attendance')) aria-current="page" @endif>{{ __('builder.attendance_title') }}</a>
                <a class="app-side-link" href="{{ route('builder.labour.wages') }}" @if (request()->routeIs('builder.labour.wages')) aria-current="page" @endif>{{ __('builder.wages_title') }}</a>
                <a class="app-side-link" href="{{ route('builder.workers.index') }}" @if (request()->routeIs('builder.workers.*')) aria-current="page" @endif>{{ __('builder.workers_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'photographer' && auth()->user()?->hasPermission('photographer.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('photographer.bookings.index') }}" @if (request()->routeIs('photographer.bookings.*')) aria-current="page" @endif><strong>{{ __('photographer.bookings_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('photographer.balances.index') }}" @if (request()->routeIs('photographer.balances.*')) aria-current="page" @endif>{{ __('photographer.balances_title') }}</a>
                <a class="app-side-link" href="{{ route('photographer.packages.index') }}" @if (request()->routeIs('photographer.packages.*')) aria-current="page" @endif>{{ __('photographer.packages_title') }}</a>
                <a class="app-side-link" href="{{ route('photographer.crew.index') }}" @if (request()->routeIs('photographer.crew.*')) aria-current="page" @endif>{{ __('photographer.crew_title') }}</a>
            @endif
            @if (($tenant->business_type ?? null) === 'broker' && auth()->user()?->hasPermission('broker.manage'))
                <p class="app-side-label">{{ __('messages.type_' . $tenant->business_type) }}</p>
                <a class="app-side-link" href="{{ route('broker.leads.index') }}" @if (request()->routeIs('broker.leads.*')) aria-current="page" @endif><strong>{{ __('broker.leads_title') }}</strong></a>
                <a class="app-side-link" href="{{ route('broker.followups.index') }}" @if (request()->routeIs('broker.followups*')) aria-current="page" @endif>{{ __('broker.followups_title') }}</a>
                <a class="app-side-link" href="{{ route('broker.properties.index') }}" @if (request()->routeIs('broker.properties.*')) aria-current="page" @endif>{{ __('broker.properties_title') }}</a>
                <a class="app-side-link" href="{{ route('broker.deals.index') }}" @if (request()->routeIs('broker.deals.*')) aria-current="page" @endif>{{ __('broker.deals_title') }}</a>
            @endif
        </nav>

        <div class="app-side-foot">
            <div class="app-user-chip">
                <span class="brand-mark brand-mark--sm" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) (auth()->user()?->name ?? $brandName)), 0, 1)) }}</span>
                <span class="app-user-meta">
                    <span class="app-user-name">{{ auth()->user()?->name }}</span>
                    <span class="app-user-sub">{{ $brandName }}</span>
                </span>
            </div>
            @if (auth()->user()?->hasPermission('reports.summary'))
                <a class="app-side-link" href="{{ route('summary.index') }}" @if (request()->routeIs('summary.index')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15v3M12 10v8M17 6v12"/></svg>
                    <span>{{ __('summary.title') }}</span>
                </a>
            @endif
            @if (auth()->user()?->hasPermission('settings.manage'))
                <a class="app-side-link" href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.edit')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <span>{{ __('settings.title') }}</span>
                </a>
                <a class="app-side-link" href="{{ route('audit.index') }}" @if (request()->routeIs('audit.index')) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
                    <span>{{ __('messages.audit_log') }}</span>
                </a>
            @endif
            @php
                $supportUnread = \Illuminate\Support\Facades\Schema::hasTable('support_tickets') && isset($tenant->id) ? app(\App\Services\SupportService::class)->tenantUnreadCount((int) $tenant->id) : 0;
                $catalogNew = \Illuminate\Support\Facades\Schema::hasTable('catalogue_enquiries') && isset($tenant->id) ? \App\Catalogue\Models\Enquiry::where('status', 'new')->count() : 0;
            @endphp
            @if (auth()->user()?->hasPermission('catalogue.manage'))
            <a class="app-side-link" href="{{ route('catalogue.entries.index') }}" @if (request()->routeIs('catalogue.*')) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                <span>{{ __('catalogue.title') }}@if (($catalogNew ?? 0) > 0) ({{ $catalogNew }})@endif</span>
            </a>
            @endif
            @if (auth()->user()?->hasPermission('support.use'))
            <a class="app-side-link" href="{{ route('support.index') }}" @if (request()->routeIs('support.*')) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                <span>{{ __('support.title') }}@if (($supportUnread ?? 0) > 0) ({{ $supportUnread }})@endif</span>
            </a>
            @endif
            <a class="app-side-link" href="{{ route('account.password.edit') }}" @if (request()->routeIs('account.password.edit')) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="10" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <span>{{ __('settings.change_password') }}</span>
            </a>
            <a class="app-side-link" href="{{ route('lang.switch', $nextLocale) }}" lang="{{ $nextLocale }}" aria-label="{{ __('messages.switch_to_' . $nextLocale) }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>
                <span>{{ __('messages.language_' . $nextLocale) }}</span>
            </a>
            <form method="post" action="{{ route('logout') }}">@csrf
                <button type="submit" class="app-logout-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
                    <span>{{ __('messages.logout') }}</span>
                </button>
            </form>
        </div>
    </aside>
    <div class="app-scrim" x-show="side" x-cloak @click="side = false" aria-hidden="true"></div>

    <div class="app-main-col">
        <header class="app-topbar no-print">
            <button type="button" class="app-menu-btn" @click="side = true" aria-label="{{ __('messages.menu') }}" aria-haspopup="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <span class="app-topbar-brand"><span class="brand-mark brand-mark--sm" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) $brandName), 0, 1)) }}</span>{{ $brandName }}</span>
            <span class="app-topbar-tenant">{{ $brandName }}</span>
            <span class="spacer"></span>
            <span class="app-topbar-user">{{ auth()->user()?->name }}</span>
            <div class="app-topbar-actions">
                <a href="{{ route('account.password.edit') }}" class="app-topbar-btn">{{ __('messages.profile') }}</a>
                <select class="app-topbar-select" onchange="location.href=this.options[this.selectedIndex].dataset.url">
                    @foreach(['en','mr','hi'] as $l)
                    <option value="{{ $l }}" {{ app()->getLocale() === $l ? 'selected' : '' }} data-url="{{ route('lang.switch', $l) }}">{{ __('messages.language_' . $l) }}</option>
                    @endforeach
                </select>
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button type="submit" class="app-topbar-btn app-topbar-btn--danger">{{ __('messages.logout') }}</button>
                </form>
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="wrap app-main">
            @include('layouts._flash')
            @yield('content')
        </main>
    </div>
</div>
<script>
(function () {
    var summary = document.getElementById('error-summary');
    if (summary) { summary.focus(); }
    document.addEventListener('alpine:init', function () {
        document.documentElement.classList.add('alpine-ready');
    });
})();
</script>
<script defer src="{{ asset('js/alpine.min.js') }}?v={{ $jsV }}"></script>
<script>
if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
</script>
</body>
</html>
