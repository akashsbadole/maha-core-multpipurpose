<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('admin.panel')) — {{ config('app.name') }}</title>
    @php
        $cssV = @filemtime(public_path('css/app.css')) ?: 1;
        $admV = @filemtime(public_path('css/admin.css')) ?: 1;
        $jsV = @filemtime(public_path('js/alpine.min.js')) ?: 1;
        $locale = app()->getLocale();
        $nextLocale = ['en' => 'mr', 'mr' => 'hi', 'hi' => 'en'][$locale] ?? 'mr';
    @endphp
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ $admV }}">
</head>
<body class="adm-body">
<a class="skip-link" href="#main-content">{{ __('admin.skip_to_main') }}</a>
<div class="adm-shell" x-data="{ side: false }">
    <aside class="adm-sidebar" :class="side && 'is-open'">
        <div class="adm-brand">
            <span class="adm-brand-mark" aria-hidden="true">{{ strtoupper(substr((string) config('app.name', 'M'), 0, 1)) }}</span>
            <span class="adm-brand-text">
                <span class="adm-brand-name">{{ config('app.name') }}</span>
                <span class="adm-brand-panel">{{ __('admin.panel') }}</span>
            </span>
        </div>
        <nav class="adm-nav" aria-label="{{ __('admin.panel') }}">
            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                <span>{{ __('admin.nav_dashboard') }}</span>
            </a>
            <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>{{ __('admin.nav_users') }}</span>
            </a>
            <a href="{{ route('admin.tenants.index') }}" @if (request()->routeIs('admin.tenants.*')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M9 21v-6h6v6"/><path d="M9 10h.01M15 10h.01M12 7h.01"/></svg>
                <span>{{ __('admin.nav_tenants') }}</span>
            </a>
            @php
                $supportOpen = \Illuminate\Support\Facades\Schema::hasTable('support_tickets') ? app(\App\Services\SupportService::class)->adminOpenCount() : 0;
                $errorsOpen = \Illuminate\Support\Facades\Schema::hasTable('error_issues') ? \App\Models\ErrorIssue::unresolved()->count() : 0;
            @endphp
            <a href="{{ route('admin.support.index') }}" @if (request()->routeIs('admin.support.*')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                <span>{{ __('admin.nav_support') }}@if ($supportOpen > 0) ({{ $supportOpen }})@endif</span>
            </a>
            <a href="{{ route('admin.errors.index') }}" @if (request()->routeIs('admin.errors.*')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg>
                <span>{{ __('admin.nav_errors') }}@if ($errorsOpen > 0) ({{ $errorsOpen }})@endif</span>
            </a>
            <a href="{{ route('admin.audit.index') }}" @if (request()->routeIs('admin.audit.*')) aria-current="page" @endif>
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 8v4l3 2"/><circle cx="12" cy="12" r="9"/></svg>
                <span>{{ __('admin.nav_audit') }}</span>
            </a>
        </nav>
        <div class="adm-sidebar-foot">
            @if (auth()->user())
                <div class="adm-me">
                    <span class="adm-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(trim((string) auth()->user()->name), 0, 1)) }}</span>
                    <span>
                        <span class="adm-me-name">{{ auth()->user()->name }}</span>
                        <span class="adm-badge adm-badge--role-{{ auth()->user()->role }}">{{ __('admin.role_' . auth()->user()->role) }}</span>
                    </span>
                </div>
            @endif
            <a class="adm-foot-link" href="{{ route('landing.public') }}">{{ __('admin.view_landing') }}</a>
            <a class="adm-foot-link" href="{{ route('lang.switch', $nextLocale) }}" lang="{{ $nextLocale }}" aria-label="{{ __('messages.switch_to_' . $nextLocale) }}">{{ __('messages.language_' . $nextLocale) }}</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="adm-logout">{{ __('messages.logout') }}</button></form>
        </div>
    </aside>
    <div class="adm-scrim" x-show="side" x-cloak @click="side = false" aria-hidden="true"></div>

    <div class="adm-content">
        <header class="adm-topbar">
            <button type="button" class="adm-menu-btn" @click="side = true" aria-label="{{ __('messages.menu') }}" aria-haspopup="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <span class="adm-topbar-title">{{ __('admin.panel') }}</span>
            <p class="adm-topbar-user">
                <span>{{ auth()->user()?->name }}</span>
                @if (auth()->user())
                    <span class="adm-badge adm-badge--role-{{ auth()->user()->role }}">{{ __('admin.role_' . auth()->user()->role) }}</span>
                @endif
            </p>
            <div class="adm-topbar-actions">
                <a href="{{ route('admin.users.show', auth()->user()->id) }}" class="adm-topbar-btn">{{ __('messages.profile') }}</a>
                <select class="adm-topbar-select" onchange="location.href=this.options[this.selectedIndex].dataset.url">
                    @foreach(['en','mr','hi'] as $l)
                    <option value="{{ $l }}" {{ app()->getLocale() === $l ? 'selected' : '' }} data-url="{{ route('lang.switch', $l) }}">{{ __('messages.language_' . $l) }}</option>
                    @endforeach
                </select>
                <form method="post" action="{{ route('admin.logout') }}">@csrf
                    <button type="submit" class="adm-topbar-btn adm-topbar-btn--danger">{{ __('messages.logout') }}</button>
                </form>
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="adm-main">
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
</body>
</html>
