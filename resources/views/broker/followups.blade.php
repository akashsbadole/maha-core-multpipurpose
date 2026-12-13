@extends('layouts.app')
@section('title', __('broker.followups_title'))
@section('content')
<h1>{{ __('broker.followups_title') }}</h1>
<div class="card"><h2 class="bad">{{ __('broker.followups_overdue') }}</h2>
@forelse ($overdue as $l)
<p><a href="{{ route('broker.leads.show', $l) }}"><strong>{{ $l->name }}</strong></a> — {{ $l->next_follow_up_on?->format('d/m/Y') }}
<a href="tel:+{{ $l->phone }}">{{ __('broker.phone') }}</a>
@php($link = $wa($l)) @if ($link) <a class="btn wa" href="{{ $link }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>
<div class="card"><h2>{{ __('broker.followups_today') }}</h2>
@forelse ($today as $l)
<p><a href="{{ route('broker.leads.show', $l) }}"><strong>{{ $l->name }}</strong></a>
<a href="tel:+{{ $l->phone }}">{{ __('broker.phone') }}</a>
@php($link = $wa($l)) @if ($link) <a class="btn wa" href="{{ $link }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>
@endsection
