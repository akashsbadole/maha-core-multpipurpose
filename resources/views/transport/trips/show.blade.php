@extends('layouts.app')
@section('title', __('transport.trips_title'))
@section('content')
<h1>{{ $trip->vehicle?->registration }} — {{ $trip->started_on?->format('d/m/Y') }}</h1>
<p class="muted">{{ $trip->driver?->name ?? '—' }} · {{ __('transport.status_'.$trip->status) }} @if ($trip->route_note) · {{ $trip->route_note }} @endif</p>

<div class="card">
<h2>{{ __('transport.lrs_title') }}</h2>
<div class="table-scroll"><table>
<thead><tr><th scope="col">{{ __('transport.lr_number') }}</th><th scope="col">{{ __('transport.consignor') }}</th><th scope="col">{{ __('transport.from_place') }} → {{ __('transport.to_place') }}</th><th scope="col" class="right">{{ __('transport.total') }}</th><th scope="col">{{ __('transport.delivered_on') }}</th></tr></thead>
<tbody>
@forelse ($trip->lrs as $lr)
<tr><td><a href="{{ route('transport.lrs.show', $lr) }}">{{ $lr->number }}</a></td><td>{{ $lr->consignorParty?->name }}</td><td>{{ $lr->from_place }} → {{ $lr->to_place }}</td><td class="right">@inr($lr->totalPaise())</td><td>{{ $lr->delivered_on?->format('d/m/Y') ?? '—' }}</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
<div class="actions"><a class="btn secondary" href="{{ route('transport.lrs.create', ['trip_id' => $trip->id]) }}">+ {{ __('transport.add_lr') }}</a></div>

<h2>{{ __('transport.profit_title') }}</h2>
<p>{{ __('transport.freight_total') }} @inr((int)$profit['freight_paise']) · {{ __('transport.loading_total') }} @inr((int)$profit['loading_paise']) · {{ __('transport.detention_total') }} @inr((int)$profit['detention_paise']) · {{ __('transport.expenses_total') }} @inr((int)$profit['expenses_paise']) · <strong>{{ __('transport.profit') }} @inr((int)$profit['profit_paise'])</strong> · {{ __('transport.driver_advance_total') }} @inr((int)$profit['driver_advance_paise'])</p>
<p>{{ __('transport.distance_km') }} {{ $trip->distance_km ?? '—' }} · {{ __('transport.fuel_litres') }} {{ $trip->fuel_litres ?? '—' }} · <strong>{{ __('transport.mileage') }} {{ ($profit['mileage_kmpl'] ?? null) !== null ? $profit['mileage_kmpl'] . ' km/l' : '—' }}</strong></p>
</div>

<div class="card">
<h2>{{ __('transport.expenses_title') }}</h2>
@forelse ($trip->expenses as $e)<p>{{ __('transport.kind_'.$e->kind) }} — {{ $e->label }} · @inr((int)$e->amount_paise) · {{ $e->spent_on?->format('d/m/Y') }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('transport.trips.expenses.store', $trip) }}">
@csrf
<div class="row">
<div><label for="kind">{{ __('transport.expense_kind') }}</label><select id="kind" name="kind">@foreach (\App\Transport\Models\TripExpense::KINDS as $k)<option value="{{ $k }}">{{ __('transport.kind_'.$k) }}</option>@endforeach</select></div>
<div><label for="label">{{ __('transport.expense_label') }}</label><input id="label" name="label" required maxlength="150"></div>
<div><label for="amount_rupees">{{ __('transport.expense_amount') }}</label><input id="amount_rupees" type="number" step="0.01" min="0.01" name="amount_rupees" required></div>
<div><label for="vendor_party_id">{{ __('transport.vendor_party') }}</label><select id="vendor_party_id" name="vendor_party_id"><option value="">{{ __('transport.vendor_none') }}</option>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="method">{{ __('photographer.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="spent_on">{{ __('transport.spent_on') }}</label><input id="spent_on" type="date" name="spent_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('transport.add_expense') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('transport.driver_advance_title') }}</h2>
<form method="post" action="{{ route('transport.trips.advance.store', $trip) }}">
@csrf
<div class="row">
<div><label for="amount_rupees2">{{ __('transport.advance_amount') }}</label><input id="amount_rupees2" type="number" step="0.01" min="0.01" name="amount_rupees" required></div>
<div><label for="method2">{{ __('photographer.method') }}</label><select id="method2" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('messages.date') }}</label><input id="paid_on" type="date" name="paid_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('transport.give_advance') }}</button></div>
</form>
</div>
@endsection
