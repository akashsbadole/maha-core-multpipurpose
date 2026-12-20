<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $tenant->name }} â€” {{ __('catalogue.title') }}</title>
@php $cssV = @filemtime(public_path('css/app.css')) ?: 1; $lpV = @filemtime(public_path('css/landing.css')) ?: 1; @endphp
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ $cssV }}">
<link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ $lpV }}">
</head>
<body class="lp">
<a class="skip-link" href="#main-content">{{ __('messages.skip_to_main') }}</a>
@include('partials.calculator-header')
<main id="main-content" class="wrap" style="max-width:860px;margin:0 auto;padding:1rem">
    @include('layouts._flash')
    <header style="text-align:center;padding:1.2rem 0">
        <h1>{{ $tenant->name }}</h1>
        @if ($tenant->address)<p class="muted">{{ $tenant->address }}</p>@endif
        @if ($tenant->phone)<p class="muted">{{ $tenant->phone }}</p>@endif
    </header>
    @forelse ($entries as $e)
    <article class="card" style="margin-bottom:1rem">
        @if ($e->photo_path)<p style="text-align:center"><img src="{{ route('catalogue.public.photo', [$tenant->slug, $e->id]) }}" alt="{{ $e->profile_name }}" style="max-width:100%;max-height:320px;object-fit:cover"></p>@endif
        <h2>{{ $e->profile_name }}</h2>
        <p class="muted">{{ $e->company_name }}</p>
        @if ($e->description)<p style="white-space:pre-wrap">{{ $e->description }}</p>@endif
        <p><strong>{{ $e->price_paise !== null ? 'â‚¹'.number_format($e->price_paise / 100, 0) : __('catalogue.price_on_enquiry') }}</strong></p>
        <div class="actions">
            <a class="btn" href="#enquire-{{ $e->id }}">{{ __('catalogue.enquire') }}</a>
            @if ($e->url)<a class="btn secondary" href="{{ $e->url }}" target="_blank" rel="noopener">{{ __('catalogue.url') }}</a>@endif
        </div>
        <form id="enquire-{{ $e->id }}" method="post" action="{{ route('catalogue.public.store', $tenant->slug) }}" style="margin-top:1rem">
            @csrf
            <input type="hidden" name="catalogue_entry_id" value="{{ $e->id }}">
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
            <div class="row">
                <div><label for="name-{{ $e->id }}">{{ __('catalogue.name') }}</label><input id="name-{{ $e->id }}" name="name" required maxlength="150" value="{{ old('name') }}"></div>
                <div><label for="phone-{{ $e->id }}">{{ __('catalogue.phone') }}</label><input id="phone-{{ $e->id }}" name="phone" required maxlength="20" value="{{ old('phone') }}"></div>
            </div>
            <label for="message-{{ $e->id }}">{{ __('catalogue.message') }}</label>
            <textarea id="message-{{ $e->id }}" name="message" rows="3" required maxlength="2000"></textarea>
            <div class="actions"><button class="btn">{{ __('catalogue.send_enquiry') }}</button></div>
        </form>
    </article>
    @empty
    <p class="muted" style="text-align:center">{{ __('catalogue.nothing_entries') }}</p>
    @endforelse
    <article class="card">
        <h2>{{ __('catalogue.enquire') }}</h2>
        <form method="post" action="{{ route('catalogue.public.store', $tenant->slug) }}">
            @csrf
            <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
            <div class="row">
                <div><label for="gname">{{ __('catalogue.name') }}</label><input id="gname" name="name" required maxlength="150"></div>
                <div><label for="gphone">{{ __('catalogue.phone') }}</label><input id="gphone" name="phone" required maxlength="20"></div>
            </div>
            <label for="gmessage">{{ __('catalogue.message') }}</label>
            <textarea id="gmessage" name="message" rows="3" required maxlength="2000"></textarea>
            <div class="actions"><button class="btn">{{ __('catalogue.send_enquiry') }}</button></div>
        </form>
    </article>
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


