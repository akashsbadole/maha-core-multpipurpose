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
            <a class="adm-foot-link" href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}" lang="{{ app()->getLocale() === 'mr' ? 'en' : 'mr' }}" aria-label="{{ app()->getLocale() === 'mr' ? __('admin.lang_to_en') : __('admin.lang_to_mr') }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="adm-logout">{{ __('messages.logout') }}</button></form>
        </div>
    </aside>
    <div class="adm-scrim" x-show="side" x-cloak @click="side = false" aria-hidden="true"></div>

    <div class="adm-content">
        <header class="adm-topbar">
            <button type="button" class="adm-menu-btn" @click="side = true" aria-label="{{ app()->getLocale() === 'mr' ? 'मेनू' : 'Menu' }}" aria-haspopup="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
            <span class="adm-topbar-title">{{ __('admin.panel') }}</span>
            <p class="adm-topbar-user">
                <span>{{ auth()->user()?->name }}</span>
                @if (auth()->user())
                    <span class="adm-badge adm-badge--role-{{ auth()->user()->role }}">{{ __('admin.role_' . auth()->user()->role) }}</span>
                @endif
            </p>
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
