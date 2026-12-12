<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('admin.panel')) — {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="adm-body">
<a class="skip-link" href="#main-content">{{ __('admin.skip_to_main') }}</a>
<div class="adm-shell">
    <aside class="adm-sidebar">
        <div class="adm-brand">
            <span class="adm-brand-mark" aria-hidden="true">{{ strtoupper(substr((string) config('app.name', 'M'), 0, 1)) }}</span>
            <span class="adm-brand-text">
                <span class="adm-brand-name">{{ config('app.name') }}</span>
                <span class="adm-brand-panel">{{ __('admin.panel') }}</span>
            </span>
        </div>
        <nav class="adm-nav" aria-label="{{ __('admin.panel') }}">
            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>{{ __('admin.nav_dashboard') }}</a>
            <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>{{ __('admin.nav_users') }}</a>
            <a href="{{ route('admin.tenants.index') }}" @if (request()->routeIs('admin.tenants.*')) aria-current="page" @endif>{{ __('admin.nav_tenants') }}</a>
        </nav>
        <div class="adm-sidebar-foot">
            <a href="{{ route('landing.public') }}">{{ __('admin.view_landing') }}</a>
            <a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}" lang="{{ app()->getLocale() === 'mr' ? 'en' : 'mr' }}" aria-label="{{ app()->getLocale() === 'mr' ? __('admin.lang_to_en') : __('admin.lang_to_mr') }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="adm-logout">{{ __('messages.logout') }}</button></form>
        </div>
    </aside>
    <div class="adm-content">
        <header class="adm-topbar">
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
})();
</script>
</body>
</html>
