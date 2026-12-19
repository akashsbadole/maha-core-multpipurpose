@extends('layouts.app')
@section('title', $booking->title)
@section('content')
<h1>{{ $booking->title }}</h1>
<p class="muted">{{ $booking->party?->name }} · {{ $booking->resource?->name }} · {{ $booking->date_from?->format('d/m/Y') }} – {{ $booking->date_to?->format('d/m/Y') }} · {{ __('events.slot_'.$booking->slot) }} · {{ __('events.stage_'.$booking->stage) }}
@if ($booking->isTentativeExpired()) <span class="bad">{{ __('events.tentative_expired') }}</span> @endif</p>

<div class="actions no-print">
<a class="btn secondary" href="{{ route('events.bookings.pdf', $booking) }}" target="_blank" rel="noopener">{{ __('events.booking_pdf') }}</a>
@if ($booking->stage !== 'cancelled')
<form method="post" action="{{ route('events.bookings.cancel', $booking) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf<button class="btn secondary">{{ __('events.cancel_booking') }}</button></form>
@endif
</div>

<div class="card">
<h2>{{ __('events.stage') }}</h2>
<form method="post" action="{{ route('events.bookings.stage', $booking) }}">
@csrf
<div class="row">
<div><label for="stage">{{ __('events.stage') }}</label><select id="stage" name="stage">@foreach (\App\Events\Models\Booking::STAGES as $s)<option value="{{ $s }}" @selected($booking->stage === $s)>{{ __('events.stage_'.$s) }}</option>@endforeach</select></div>
<div><label for="hold_expires_on">{{ __('events.hold_expires_on') }}</label><input id="hold_expires_on" type="date" name="hold_expires_on" value="{{ $booking->hold_expires_on?->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('messages.save') }}</button></div>
</form>
<p>{{ __('events.deposit_received') }}: @inr((int)$booking->deposit_received_paise) · {{ __('events.deposit') }}: @inr((int)$booking->deposit_paise)</p>
<form method="post" action="{{ route('events.bookings.deposit', $booking) }}">
@csrf
<div class="row">
<div><label for="amount">{{ __('events.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('events.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('messages.date') }}</label><input id="paid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('events.record_deposit') }}</button></div>
</form>
@if ($booking->invoice)<p>{{ __('events.invoice') }}: <a href="{{ route('invoices.show', $booking->invoice) }}">{{ $booking->invoice->number }}</a> · {{ __('events.due') }} <span class="bad">@inr($booking->invoice->duePaise())</span></p>@endif
@if ($booking->party && $booking->party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $booking->party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif
</div>

<div class="card">
<h2>{{ __('events.quotes') }}</h2>
@forelse ($booking->quotes as $q)
<div style="border-bottom:1px solid var(--line);padding:.4rem 0">
<strong>#{{ $q->id }}</strong> {{ __('events.qstatus_'.$q->status) }} · @inr($q->totalPaise())
<ul>@foreach ($q->lines as $l)<li>{{ $l->description }} — {{ rtrim(rtrim((string)$l->qty,'0'),'.') }} × @inr((int)$l->rate_paise)
@if ($q->status === 'draft')<form method="post" action="{{ route('events.bookings.quote-lines.plates', [$booking, $l]) }}" style="display:inline-flex;gap:.25rem;margin-left:.4rem">@csrf<input type="number" min="1" name="guests" value="{{ (int)$l->qty }}" aria-label="{{ __('events.guests') }}" style="width:6rem"><button class="btn secondary">{{ __('events.change_plates') }}</button></form>@endif
</li>@endforeach</ul>
@if ($q->status !== 'accepted')
<form method="post" action="{{ route('events.bookings.quotes.accept', [$booking, $q]) }}" style="display:flex;gap:.4rem;align-items:end">@csrf
<div><label>{{ __('events.issue_date') }}<input type="date" name="issue_date" required value="{{ today()->toDateString() }}"></label></div>
<button class="btn secondary">{{ __('events.accept_quote') }}</button></form>
@endif
</div>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" action="{{ route('events.bookings.quotes.store', $booking) }}">
@csrf
<div class="row">
<div><label>{{ __('tailor.item_desc') }}<input name="lines[0][description]" required></label></div>
<div><label>{{ __('photographer.quote_qty') }}<input type="number" step="0.001" min="0.001" name="lines[0][qty]" value="1" required></label></div>
<div><label>{{ __('photographer.quote_rate') }}<input type="number" step="0.01" min="0" name="lines[0][rate]" required></label></div>
<div><label>{{ __('photographer.gst_rate') }}<select name="lines[0][gst_rate]">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach</select></label></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('events.quotes') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('events.package_quote') }}</h2>
<form method="post" action="{{ route('events.bookings.package-quote', $booking) }}">
@csrf
<div class="row">
<div><label for="pkg">{{ __('events.packages_title') }}</label><select id="pkg" name="package_id" required>@foreach ($packages as $pkg)<option value="{{ $pkg->id }}">{{ $pkg->name }} — @inr((int)$pkg->price_paise)</option>@endforeach</select></div>
<div><label for="guests">{{ __('events.guests') }}</label><input id="guests" type="number" min="1" name="guests" required></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('events.package_quote') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('events.vendor_payments') }}</h2>
@forelse ($booking->vendorPayments as $vp)<p>{{ $vp->label }} — {{ $vp->vendor?->name }} · @inr((int)$vp->amount_paise) · {{ $vp->paid_on?->format('d/m/Y') }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('events.bookings.vendor-payments.store', $booking) }}">
@csrf
<div class="row">
<div><label for="vendor_party_id">{{ __('events.vendor') }}</label><select id="vendor_party_id" name="vendor_party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="vlabel">{{ __('events.label') }}</label><input id="vlabel" name="label" required maxlength="255"></div>
<div><label for="vamount">{{ __('events.amount') }}</label><input id="vamount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="vpaid_on">{{ __('messages.date') }}</label><input id="vpaid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="vmethod">{{ __('events.method') }}</label><select id="vmethod" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn">{{ __('events.pay_vendor') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('events.checklist') }}</h2>
@forelse ($booking->checklistItems as $item)
<form method="post" action="{{ route('events.bookings.checklist.toggle', [$booking, $item]) }}">
@csrf
<label><input type="checkbox" onchange="this.form.submit()" @checked($item->done)> {{ $item->label }}</label>
@if ($item->done_at)<span class="muted">{{ $item->done_at->format('d/m/Y H:i') }}</span>@endif
</form>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('events.bookings.checklist.seed', $booking) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('events.seed_checklist') }}</button></form>
<form method="post" action="{{ route('events.bookings.checklist.store', $booking) }}" style="display:inline-flex;gap:.3rem">@csrf
<input name="label" required maxlength="255" aria-label="{{ __('events.add_check_item') }}" placeholder="{{ __('events.add_check_item') }}">
<button class="btn secondary">{{ __('events.add_check_item') }}</button></form>
</div>

<div class="card">
<h2>{{ __('events.schedules') }}</h2>
@forelse ($booking->schedules as $s)
<p>{{ $s->label ?? __('events.instalment') }} — {{ $s->due_on?->format('d/m/Y') }} · @inr((int)$s->amount_paise)
@if ($s->invoice) <a href="{{ route('invoices.show', $s->invoice) }}">{{ $s->invoice->number }}</a> · {{ __('events.due') }} <span class="bad">@inr($s->invoice->duePaise())</span>
@else
<form method="post" action="{{ route('events.bookings.schedules.invoice', [$booking, $s]) }}" style="display:inline-flex;gap:.3rem">@csrf<input type="date" name="issue_date" required value="{{ today()->toDateString() }}" aria-label="{{ __('events.issue_date') }}"><button class="btn secondary">{{ __('events.make_invoice') }}</button></form>
@endif</p>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse

<form method="post" action="{{ route('events.bookings.schedules.store', $booking) }}">
@csrf
<div class="row">
<div><label for="label">{{ __('events.label') }}</label><input id="label" name="label" maxlength="200"></div>
<div><label for="samount">{{ __('events.amount') }}</label><input id="samount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="due_on">{{ __('events.due_on') }}</label><input id="due_on" type="date" name="due_on" required></div>
</div>
<label><input type="checkbox" name="invoice_now" value="1"> {{ __('events.invoice_now') }}</label>
<div class="actions"><button class="btn secondary">{{ __('events.add_schedule') }}</button></div>
</form>
</div>
@endsection
