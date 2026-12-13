@extends('layouts.app')
@section('title', __('salon.board_title'))
@section('content')
<h1>{{ __('salon.board_title') }} — {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}</h1>

<form method="get" class="card" style="margin-bottom:1rem">
<div class="row"><div><label for="date">{{ __('salon.date') }}</label><input id="date" type="date" name="date" value="{{ $date }}"></div></div>
<div class="actions"><button class="btn secondary">{{ __('messages.search') }}</button></div>
</form>

<div class="card">
<h2>{{ __('salon.book') }}</h2>
<form method="post" action="{{ route('salon.appointments.book') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('salon.customer') }}</label><select id="party_id" name="party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->phone ? ' (+'.$p->phone.')' : '' }}</option>@endforeach</select></div>
<div><label for="customer_name">{{ __('salon.customer_name') }}</label><input id="customer_name" name="customer_name" maxlength="120"></div>
<div><label for="customer_phone">{{ __('salon.customer_phone') }}</label><input id="customer_phone" name="customer_phone" maxlength="20"></div>
<div><label for="staff_id">{{ __('salon.staff_title') }}</label><select id="staff_id" name="staff_id"><option value="">—</option>
@foreach ($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
<div><label for="starts_at">{{ __('salon.starts_at') }}</label><input id="starts_at" type="datetime-local" name="starts_at" required value="{{ now()->format('Y-m-d\TH:i') }}"></div>
</div>
<fieldset><legend>{{ __('salon.services') }}</legend>
@foreach ($services as $svc)<label style="display:inline-block;margin:.2rem .6rem .2rem 0"><input type="checkbox" name="service_ids[]" value="{{ $svc->id }}"> {{ $svc->name }} (@inr($svc->price_paise))</label>@endforeach
</fieldset>
<label><input type="checkbox" name="walkin" value="1"> {{ __('salon.walkin') }}</label>
<div class="actions"><button class="btn">{{ __('salon.book') }}</button></div>
</form>
</div>

<div class="card table-scroll"><table>
<thead><tr><th scope="col">{{ __('salon.queue') }}</th><th scope="col">{{ __('salon.customer') }}</th><th scope="col">{{ __('salon.services') }}</th><th scope="col">{{ __('salon.starts_at') }}–{{ __('salon.ends_at') }}</th><th scope="col">{{ __('salon.status') }}</th><th scope="col">{{ __('salon.loyalty_points') }}</th><th scope="col" class="no-print">{{ __('salon.billable') }}</th></tr></thead>
<tbody>
@forelse ($appointments as $a)
<tr><td>{{ $a->queue_seq ?? '—' }}{{ $a->walkin ? ' 🚶' : '' }}</td>
<td><a href="{{ route('salon.customers.show', $a->party) }}"><strong>{{ $a->party?->name }}</strong></a><br><span class="muted">{{ $a->staff?->name ?? '—' }}</span></td>
<td>@foreach ($a->lines as $l){{ $l->description }}@if ($l->prepaid_package_id) <span class="muted">({{ __('salon.packages_title') }})</span> @endif<br>@endforeach</td>
<td>{{ $a->starts_at?->format('H:i') }}–{{ $a->ends_at?->format('H:i') }}</td>
<td>{{ __('salon.status_'.$a->status) }}
<form method="post" action="{{ route('salon.appointments.status', $a) }}" style="display:flex;gap:.25rem;margin-top:.2rem">@csrf
<select name="status" aria-label="{{ __('salon.status') }}">@foreach ($statuses as $st)<option value="{{ $st }}" @selected($a->status === $st)>{{ __('salon.status_'.$st) }}</option>@endforeach</select>
<button class="btn secondary">{{ __('messages.save') }}</button></form></td>
<td>{{ $loyalty[$a->party_id] ?? 0 }}</td>
<td class="no-print">
@if (!in_array($a->status, ['done','cancelled','no_show']))
<form method="post" action="{{ route('salon.appointments.redeem', $a) }}" style="display:flex;gap:.25rem;margin-bottom:.3rem">@csrf
<select name="package_id" aria-label="{{ __('salon.packages_title') }}">@foreach ($packages->where('party_id', $a->party_id) as $pkg)<option value="{{ $pkg->id }}">{{ $pkg->name }} ({{ $pkg->remaining_sessions }})</option>@endforeach</select>
<button class="btn secondary">{{ __('salon.redeem_package') }}</button></form>
<form method="post" action="{{ route('salon.appointments.products.store', $a) }}" style="display:flex;gap:.25rem;margin-bottom:.3rem">@csrf
<select name="product_id" aria-label="{{ __('salon.products_title') }}">@foreach ($products as $prod)<option value="{{ $prod->id }}">{{ $prod->name }} (@inr((int)$prod->price_paise))</option>@endforeach</select>
<input type="number" step="0.001" min="0.001" name="qty" value="1" aria-label="{{ __('salon.qty') }}" style="width:5rem">
<button class="btn secondary">{{ __('salon.add_to_bill') }}</button></form>
<form method="post" action="{{ route('salon.appointments.complete', $a) }}">
@csrf
<div class="row">
<div><label>{{ __('salon.cash') }}<input type="number" step="0.01" min="0" name="cash"></label></div>
<div><label>{{ __('salon.upi') }}<input type="number" step="0.01" min="0" name="upi"></label></div>
<div><label>{{ __('salon.redeem_points') }}<input type="number" min="0" name="redeem_points"></label></div>
</div>
<button class="btn">{{ __('salon.complete') }}</button>
</form>
@endif
@if ($a->status === 'done' && ($reviewLinks[$a->id] ?? null))
<a class="btn wa" href="{{ $reviewLinks[$a->id] }}" target="_blank" rel="noopener">{{ __('salon.review_request') }}</a>
@endif
</td></tr>
@empty<tr><td colspan="7" class="muted">{{ __('messages.nothing_yet') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
