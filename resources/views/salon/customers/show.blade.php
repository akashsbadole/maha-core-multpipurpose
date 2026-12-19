@extends('layouts.app')
@section('title', $party->name)
@section('content')
<h1>{{ $party->name }}</h1>
<p class="muted">{{ $party->phone ? '+'.$party->phone : '' }} · {{ __('salon.loyalty_points') }}: <strong>{{ $loyaltyPoints }}</strong> @if ($balance > 0) · {{ __('messages.balance') }} <span class="bad">@inr($balance)</span> @endif</p>

@if ($party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif

<div class="card">
<h2>{{ __('salon.notes') }}</h2>
@forelse ($notes as $n)<p>{{ $n->body }} <span class="muted">— {{ $n->author?->name }} · {{ $n->created_at?->format('d/m/Y') }}</span></p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('salon.customers.notes.store', $party) }}">
@csrf
<label for="body">{{ __('salon.add_note') }}</label>
<textarea id="body" name="body" rows="2" required></textarea>
<div class="actions"><button class="btn secondary">{{ __('salon.add_note') }}</button></div>
</form>
</div>

@if ($packages->isNotEmpty())
<div class="card"><h2>{{ __('salon.packages_title') }}</h2>
@foreach ($packages as $pkg)<p>{{ $pkg->name }} — {{ $pkg->sessions_used }}/{{ $pkg->total_sessions }} ({{ __('salon.remaining') }} {{ $pkg->remaining_sessions }})</p>@endforeach
</div>
@endif

<div class="card"><h2>{{ __('salon.appointments') }}</h2>
@forelse ($appointments as $a)<p>{{ $a->starts_at?->format('d/m/Y H:i') }} — {{ __('salon.status_'.$a->status) }} · @foreach ($a->lines as $l){{ $l->description }} @endforeach</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>
@endsection
