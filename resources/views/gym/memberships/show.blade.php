@extends('layouts.app')
@section('title', $membership->party?->name)
@section('content')
<h1>{{ $membership->party?->name }}</h1>
<p class="muted">{{ $membership->plan?->name }} · {{ $membership->start_on?->format('d/m/Y') }} → {{ $membership->end_on?->format('d/m/Y') }} · {{ __('gym.frozen_days_total') }}: {{ $membership->frozen_days_total }}</p>
@if ($membership->invoice)<p>{{ __('gym.invoice') }}: <a href="{{ route('invoices.show', $membership->invoice) }}">{{ $membership->invoice->number }}</a> · {{ __('gym.due') }} <span class="bad">@inr($membership->invoice->duePaise())</span></p>@endif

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
