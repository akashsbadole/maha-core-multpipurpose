@extends('layouts.app')
@section('title', __('dairy.produce_title'))
@section('content')
<h1>{{ __('dairy.produce_title') }}</h1>

<div class="card">
<h2>{{ __('dairy.commodities') }}</h2>
<form method="post" action="{{ route('dairy.produce.commodities.store') }}" style="display:flex;gap:.4rem;align-items:end">
@csrf<div><label for="cname">{{ __('dairy.commodity_name') }}</label><input id="cname" name="name" required maxlength="120"></div>
<button class="btn">{{ __('dairy.add_commodity') }}</button></form>
<p>@foreach ($commodities as $c)<a href="{{ route('dairy.produce.history', $c) }}">{{ $c->name }}</a>@if (!$loop->last) · @endif @endforeach</p>
</div>

<div class="card">
<h2>{{ __('dairy.daily_rate') }}</h2>
<form method="post" action="{{ route('dairy.produce.rates.store') }}">
@csrf
<div class="row">
<div><label for="on_date">{{ __('dairy.on_date') }}</label><input id="on_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="commodity_id">{{ __('dairy.commodity_name') }}</label><select id="commodity_id" name="commodity_id" required>@foreach ($commodities as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div><label for="rate">{{ __('dairy.rate_per_kg') }}</label><input id="rate" type="number" step="0.01" min="0" name="rate" required></div>
<div><label for="hamali">{{ __('dairy.hamali_per_kg') }}</label><input id="hamali" type="number" step="0.01" min="0" name="hamali"></div>
<div><label for="commission_pct">{{ __('dairy.commission_pct') }}</label><input id="commission_pct" type="number" step="0.01" min="0" max="100" name="commission_pct"></div>
</div>
<div class="actions"><button class="btn">{{ __('dairy.daily_rate') }}</button></div>
</form>
<p>@foreach ($rates as $r){{ $r->on_date?->format('d/m') }} {{ $r->commodity?->name }} @inr((int)$r->rate_paise_per_kg)/kg · @endforeach</p>
</div>

<div class="card">
<h2>{{ __('dairy.new_slip') }}</h2>
<form method="post" action="{{ route('dairy.produce.slips.store') }}">
@csrf
<div class="row">
<div><label for="farmer_party_id">{{ __('dairy.farmer') }}</label><select id="farmer_party_id" name="farmer_party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="buyer_party_id">{{ __('dairy.buyer') }}</label><select id="buyer_party_id" name="buyer_party_id"><option value="">—</option>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="scommodity_id">{{ __('dairy.commodity_name') }}</label><select id="scommodity_id" name="commodity_id" required>@foreach ($commodities as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div><label for="son_date">{{ __('dairy.on_date') }}</label><input id="son_date" type="date" name="on_date" required value="{{ today()->toDateString() }}"></div>
<div><label for="gross_kg">{{ __('dairy.gross_kg') }}</label><input id="gross_kg" type="number" step="0.001" min="0" name="gross_kg" required></div>
<div><label for="tare_kg">{{ __('dairy.tare_kg') }}</label><input id="tare_kg" type="number" step="0.001" min="0" name="tare_kg"></div>
</div>
<div class="actions"><button class="btn">{{ __('dairy.new_slip') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('dairy.invoice_buyer') }}</h2>
<form method="post" action="{{ route('dairy.produce.invoice-buyer') }}">
@csrf
<div class="row">
<div><label for="buyer2">{{ __('dairy.buyer') }}</label><select id="buyer2" name="buyer_party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="issue_date">{{ __('dairy.issue_date') }}</label><input id="issue_date" type="date" name="issue_date" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('dairy.on_date') }}</th><th scope="col">{{ __('dairy.farmer') }}</th><th scope="col">{{ __('dairy.commodity_name') }}</th><th scope="col" class="right">{{ __('dairy.net_kg') }}</th><th scope="col" class="right">{{ __('dairy.amount') }}</th><th scope="col" class="right">{{ __('dairy.hamali') }}</th><th scope="col" class="right">{{ __('dairy.commission') }}</th><th scope="col" class="right">{{ __('dairy.farmer_payable') }}</th><th scope="col"></th></tr></thead>
<tbody>
@forelse ($slips as $s)
<tr><td>{{ $s->on_date?->format('d/m/Y') }}</td><td>{{ $s->farmer?->name }}</td><td>{{ $s->commodity?->name }}</td><td class="right">{{ rtrim(rtrim((string)$s->net_kg,'0'),'.') }}</td><td class="right">@inr((int)$s->amount_paise)</td><td class="right">@inr((int)$s->hamali_paise)</td><td class="right">@inr((int)$s->commission_paise)</td><td class="right">@inr($s->farmerPayablePaise())</td>
<td>@if (!$s->invoice)<input type="checkbox" name="slip_ids[]" value="{{ $s->id }}" aria-label="{{ __('dairy.slips') }}">@else<a href="{{ route('invoices.show', $s->invoice) }}">{{ __('dairy.invoiced') }}</a>@endif</td></tr>
@empty<tr><td colspan="9" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
<div class="actions"><button class="btn">{{ __('dairy.invoice_buyer') }}</button></div>
</form>
{{ $slips->links() }}
</div>
@endsection
