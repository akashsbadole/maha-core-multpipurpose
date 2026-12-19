@extends('layouts.app')
@section('title', __('broker.rentals_title'))
@section('content')
<h1>{{ __('broker.rentals_title') }}</h1>
<p class="muted">{{ __('broker.privacy_notice') }}</p>

@if ($due->isNotEmpty())
<div class="card"><h2 class="bad">{{ __('broker.rent_due') }}</h2>
@foreach ($due as $r)<p>{{ $r->property?->title }} — {{ $r->tenantParty?->name }} · @inr((int)$r->monthly_rent_paise)</p>@endforeach
</div>
@endif

<div class="card">
<h2>{{ __('broker.add_rental') }}</h2>
<form method="post" action="{{ route('broker.rentals.store') }}">
@csrf
<div class="row">
<div><label for="property_id">{{ __('broker.properties_title') }}</label><select id="property_id" name="property_id" required>@foreach ($properties as $p)<option value="{{ $p->id }}">{{ $p->title }}</option>@endforeach</select></div>
<div><label for="tenant_party_id">{{ __('broker.tenant_party') }}</label><select id="tenant_party_id" name="tenant_party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="monthly_rent">{{ __('broker.monthly_rent') }}</label><input id="monthly_rent" type="number" step="0.01" min="0" name="monthly_rent" required></div>
<div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}%</option>@endforeach</select></div>
<div><label for="due_day">{{ __('broker.due_day') }}</label><input id="due_day" type="number" min="1" max="28" name="due_day" required value="5"></div>
<div><label for="starts_on">{{ __('broker.starts_on') }}</label><input id="starts_on" type="date" name="starts_on"></div>
</div>
<div class="actions"><button class="btn">{{ __('broker.add_rental') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('broker.properties_title') }}</th><th scope="col">{{ __('broker.tenant_party') }}</th><th scope="col" class="right">{{ __('broker.monthly_rent') }}</th><th scope="col">{{ __('broker.last_paid_on') }}</th><th scope="col" class="no-print"></th></tr></thead>
<tbody>
@forelse ($rentals as $r)
<tr><td><strong>{{ $r->property?->title }}</strong></td><td>{{ $r->tenantParty?->name }}</td><td class="right">@inr((int)$r->monthly_rent_paise)</td><td>{{ $r->last_paid_on?->format('d/m/Y') ?? '—' }}</td>
<td class="no-print right" style="white-space:nowrap">
<form method="post" action="{{ route('broker.rentals.pay', $r) }}" style="display:inline-flex;gap:.25rem">@csrf
<input type="number" step="0.01" min="0.01" name="amount" value="{{ \App\Support\Money::rupees((int)$r->monthly_rent_paise) }}" aria-label="{{ __('broker.monthly_rent') }}" style="width:7rem">
<select name="method" aria-label="{{ __('salon.method') }}">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select>
<input type="date" name="paid_on" required value="{{ today()->toDateString() }}" aria-label="{{ __('messages.date') }}">
<button class="btn">{{ __('broker.record_rent') }}</button></form>
<form method="post" action="{{ route('broker.rentals.destroy', $r) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf @method('DELETE')<button class="btn link">{{ __('messages.remove') }}</button></form>
</td></tr>
@empty<tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
{{ $rentals->links() }}
@endsection
