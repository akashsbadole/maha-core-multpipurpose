@extends('layouts.app')
@section('title', __('salon.commission_title'))
@section('content')
<h1>{{ __('salon.commission_title') }}</h1>
<form method="get" class="card" style="margin-bottom:1rem">
<div class="row">
<div><label for="from">{{ __('tailor.from') }}</label><input id="from" type="date" name="from" value="{{ $from }}"></div>
<div><label for="to">{{ __('tailor.to') }}</label><input id="to" type="date" name="to" value="{{ $to }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.staff_name') }}</th><th scope="col" class="right">{{ __('salon.lines') }}</th><th scope="col" class="right">{{ __('salon.earned') }}</th><th scope="col" class="right">{{ __('salon.commission') }}</th></tr></thead>
<tbody>
@forelse ($report as $row)
<tr><td><strong>{{ $row['staff']->name }}</strong></td><td class="right">{{ $row['lines_count'] }}</td><td class="right">@inr((int)$row['lines_paise'])</td><td class="right">@inr((int)$row['commission_paise'])</td></tr>
@empty<tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>

<div class="card">
<h2>{{ __('salon.payout') }}</h2>
<form method="post" action="{{ route('salon.commission.payout') }}">
@csrf
<div class="row">
<div><label for="staff_id">{{ __('salon.staff_title') }}</label><select id="staff_id" name="staff_id" required>@foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
<div><label for="amount">{{ __('salon.method') === '' ? '' : __('tailor.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('salon.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('messages.date') }}</label><input id="paid_on" type="date" name="paid_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('salon.payout') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('salon.loyalty_settings') }}</h2>
<form method="post" action="{{ route('salon.commission.settings') }}">
@csrf
<div class="row">
<div><label for="earn">{{ __('salon.earn_per_rupee') }}</label><input id="earn" type="number" min="0" name="earn_points_per_rupee" value="{{ $settings->earn_points_per_rupee }}" required></div>
<div><label for="redeem">{{ __('salon.redeem_paise_per_point') }}</label><input id="redeem" type="number" min="0" name="redeem_paise_per_point" value="{{ $settings->redeem_paise_per_point }}" required></div>
<div><label for="review_url">{{ __('salon.review_url') }}</label><input id="review_url" type="url" name="review_url" maxlength="500" value="{{ $settings->review_url }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
</div>
@endsection
