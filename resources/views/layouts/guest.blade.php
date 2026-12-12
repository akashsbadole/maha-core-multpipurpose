<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="guest">
    <p style="text-align:right"><a href="{{ route('lang.switch', app()->getLocale() === 'mr' ? 'en' : 'mr') }}">{{ app()->getLocale() === 'mr' ? 'English' : 'मराठी' }}</a></p>
    <h1 style="color:var(--brand)">{{ config('app.name') }}</h1>
    @include('layouts._flash')
    <div class="card">@yield('content')</div>
</div>
</body>
</html>
