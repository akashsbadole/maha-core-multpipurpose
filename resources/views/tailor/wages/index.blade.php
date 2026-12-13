@extends('layouts.app')
@section('title', __('tailor.wages_title'))
@section('content')
<h1>{{ __('tailor.wages_title') }}</h1>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="from">{{ __('tailor.from') }}</label><input id="from" type="date" name="from" value="{{ $from }}"></div>
<div><label for="to">{{ __('tailor.to') }}</label><input id="to" type="date" name="to" value="{{ $to }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('clinic.go') ?? __('messages.search') }}</button></div>
</form>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('tailor.worker') }}</th><th scope="col" class="right">{{ __('tailor.items_count') }}</th><th scope="col" class="right">{{ __('tailor.earned') }}</th></tr></thead>
<tbody>
@forelse ($totals as $t)
<tr><td><strong>{{ $t['worker']->name }}</strong></td><td class="right">{{ $t['count'] }}</td><td class="right">@inr((int)$t['total_paise'])</td></tr>
@empty<tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>

<div class="card">
<h2>{{ __('tailor.payout') }}</h2>
<form method="post" action="{{ route('tailor.wages.payout') }}">
@csrf
<div class="row">
<div><label for="worker_id">{{ __('tailor.worker') }}</label><select id="worker_id" name="worker_id" required>@foreach ($workers as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
<div><label for="amount">{{ __('tailor.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('tailor.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('messages.date') }}</label><input id="paid_on" type="date" name="paid_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('tailor.payout') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('tailor.capacity') }}</h2>
<form method="post" action="{{ route('tailor.wages.capacity') }}">
@csrf
<label for="daily_capacity">{{ __('tailor.capacity') }}</label>
<input id="daily_capacity" type="number" min="1" name="daily_capacity" value="{{ $capacity }}" required>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
</div>
@endsection
