@extends('layouts.app')
@section('title', $membership->party?->name)
@section('content')
<h1>{{ $membership->party?->name }}</h1>
<p class="muted">{{ $membership->plan?->name }} · {{ $membership->start_on?->format('d/m/Y') }} → {{ $membership->end_on?->format('d/m/Y') }} · {{ __('gym.frozen_days_total') }}: {{ $membership->frozen_days_total }}</p>
@if ($membership->invoice)<p>{{ __('gym.invoice') }}: <a href="{{ route('invoices.show', $membership->invoice) }}">{{ $membership->invoice->number }}</a> · {{ __('gym.due') }} <span class="bad">@inr($membership->invoice->duePaise())</span></p>@endif
@if ($membership->party && $membership->party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $membership->party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif
@if ($membership->trainer_name)<p>{{ __('gym.trainer') }}: {{ $membership->trainer_name }}</p>@endif
@if ($membership->referredBy)<p>{{ __('gym.referred_by') }}: {{ $membership->referredBy->name }}</p>@endif

<div class="card">
<h2>{{ __('gym.measurements') }}</h2>
@forelse ($membership->measurements as $ms)<p>{{ $ms->on_date?->format('d/m/Y') }} — {{ __('gym.weight_kg') }} {{ $ms->weight_kg ?? '—' }} · {{ __('gym.height_cm') }} {{ $ms->height_cm ?? '—' }} {{ $ms->notes }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('gym.memberships.measurements.store', $membership) }}">
@csrf
<div class="row">
<div><label for="mon_date">{{ __('messages.date') }}</label><input id="mon_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="weight_kg">{{ __('gym.weight_kg') }}</label><input id="weight_kg" type="number" step="0.01" min="0" name="weight_kg"></div>
<div><label for="height_cm">{{ __('gym.height_cm') }}</label><input id="height_cm" type="number" step="0.01" min="0" name="height_cm"></div>
<div><label for="mnotes">{{ __('coaching.notes') }}</label><input id="mnotes" name="notes" maxlength="500"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('gym.renew') }}</h2>
<form method="post" action="{{ route('gym.memberships.renew', $membership) }}">
@csrf
<div class="row">
<div><label for="collect">{{ __('gym.collect') }}</label><input id="collect" type="number" step="0.01" min="0" name="collect"></div>
<div><label for="method">{{ __('gym.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('gym.renew') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('gym.freeze') }}</h2>
@forelse ($membership->freezes as $f)<p>{{ $f->from_on?->format('d/m/Y') }} — {{ $f->days }} {{ __('gym.freeze_days') }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('gym.memberships.freeze', $membership) }}">
@csrf
<div class="row">
<div><label for="from_on">{{ __('gym.freeze_from') }}</label><input id="from_on" type="date" name="from_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="days">{{ __('gym.freeze_days') }}</label><input id="days" type="number" min="1" name="days" required></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('gym.freeze') }}</button></div>
</form>
</div>
@endsection
