@extends('layouts.app')
@section('title', __('gym.expiring_title'))
@section('content')
<h1>{{ __('gym.expiring_title') }}</h1>

<div class="card"><h2>{{ __('gym.expiring_title') }}</h2>
@forelse ($expiring as $m)<p><a href="{{ route('gym.memberships.show', $m) }}">{{ $m->party?->name }}</a> — {{ $m->end_on?->format('d/m/Y') }}
@php($link = $wa($m, 'expiry_reminder')) @if ($link) <a class="btn wa" href="{{ $link }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>

<div class="card"><h2 class="bad">{{ __('gym.expired_title') }}</h2>
@forelse ($expired as $m)<p><a href="{{ route('gym.memberships.show', $m) }}">{{ $m->party?->name }}</a> — {{ $m->end_on?->format('d/m/Y') }}
@php($link = $wa($m, 'expired_reminder')) @if ($link) <a class="btn wa" href="{{ $link }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a> @endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>

<div class="card"><h2>{{ __('gym.inactive_title') }}</h2>
@forelse ($inactive as $m)<p><a href="{{ route('gym.memberships.show', $m) }}">{{ $m->party?->name }}</a> — {{ $m->plan?->name }}</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>

<div class="card"><h2>{{ __('gym.birthdays_title') }}</h2>
@forelse ($birthdays as $row)<p>{{ $row['party']->name }} — {{ __('gym.birthday_on') }} {{ $row['next']->format('d/m/Y') }}</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
</div>
@endsection
