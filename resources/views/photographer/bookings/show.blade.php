@extends('layouts.app')
@section('title', __('photographer.bookings_title'))
@section('content')
<h1>{{ __('photographer.kind_'.$booking->event_kind) }} — {{ $booking->event_on?->format('d/m/Y') }}</h1>
<p class="muted">{{ $booking->party?->name }} · {{ __('photographer.stage_'.$booking->stage) }} @if ($booking->package) · {{ $booking->package->name }} @endif @if ($booking->venue) · {{ $booking->venue }} @endif</p>
<div class="actions no-print">
<a class="btn secondary" href="{{ route('photographer.bookings.edit', $booking) }}">{{ __('photographer.edit') }}</a>
@if ($booking->stage === 'enquiry')
<form method="post" action="{{ route('photographer.bookings.confirm', $booking) }}" style="display:inline">@csrf<button class="btn">{{ __('photographer.confirm_booking') }}</button></form>
@endif
@if ($booking->stage === 'confirmed')
<form method="post" action="{{ route('photographer.bookings.deliver', $booking) }}" style="display:inline">@csrf<button class="btn">{{ __('photographer.deliver_booking') }}</button></form>
@endif
@if ($booking->stage === 'delivered' && $reviewLink)
<a class="btn wa" href="{{ $reviewLink }}" target="_blank" rel="noopener">{{ __('photographer.review_request') }}</a>
@endif
@if (!in_array($booking->stage, ['delivered','cancelled']))
<form method="post" action="{{ route('photographer.bookings.cancel', $booking) }}" style="display:inline" onsubmit="return confirm(@js(__('photographer.delete_confirm')))">@csrf<button class="btn secondary">{{ __('photographer.cancel_booking') }}</button></form>
@endif
</div>

<div class="card">
<h2>{{ __('photographer.advance') }}</h2>
<p>{{ $hasAdvance ? __('photographer.has_advance') : __('photographer.no_advance') }}</p>
<form method="post" action="{{ route('photographer.bookings.advance', $booking) }}">
@csrf
<div class="row">
<div><label for="amount">{{ __('photographer.advance_amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('photographer.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('photographer.advance_date') }}</label><input id="paid_on" type="date" name="paid_on" required value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('photographer.advance') }}</button></div>
</form>
@if ($booking->invoice)
<p>{{ __('photographer.invoice_linked') }}: <a href="{{ route('invoices.show', $booking->invoice) }}">{{ $booking->invoice->number }}</a> · {{ __('photographer.total') }} @inr($booking->invoice->total_paise) · {{ __('photographer.due') }} <span class="bad">@inr($booking->invoice->duePaise())</span></p>
@endif
@if ($booking->party && $booking->party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $booking->party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif
</div>

<div class="card">
<h2>{{ __('photographer.quotes') }}</h2>
@forelse ($booking->quotes as $q)
<div style="border-bottom:1px solid var(--line);padding:.4rem 0">
<strong>#{{ $q->id }}</strong> {{ __('photographer.qstatus_'.$q->status) }} · {{ __('photographer.quote_total') }} @inr($q->lines->sum(fn($l) => (int) round((float)$l->qty * (int)$l->rate_paise * (1 + ((float)$l->gst_rate)/100))))
<ul>@foreach ($q->lines as $l)<li>{{ $l->description }} — {{ rtrim(rtrim((string)$l->qty,'0'),'.') }} × @inr((int)$l->rate_paise) ({{ rtrim(rtrim((string)$l->gst_rate,'0'),'.') }}%)</li>@endforeach</ul>
@if ($q->status === 'draft')<form method="post" action="{{ route('photographer.bookings.quotes.send', [$booking, $q]) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('photographer.send_quote') }}</button></form>@endif
@if ($q->status === 'sent')<form method="post" action="{{ route('photographer.bookings.quotes.accept', [$booking, $q]) }}" style="display:inline">@csrf<button class="btn">{{ __('photographer.accept_quote') }}</button></form>@endif
</div>
@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('photographer.bookings.quotes.store', $booking) }}">
@csrf
<div class="row">
<div><label>{{ __('photographer.quote_description') }}<input name="lines[0][description]" required></label></div>
<div><label>{{ __('photographer.quote_qty') }}<input type="number" step="0.001" min="0.001" name="lines[0][qty]" value="1" required></label></div>
<div><label>{{ __('photographer.quote_rate') }}<input type="number" step="0.01" min="0" name="lines[0][rate]" required></label></div>
<div><label>{{ __('photographer.gst_rate') }}<select name="lines[0][gst_rate]">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}</option>@endforeach</select></label></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('photographer.create_quote') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('photographer.assignments') }}</h2>
@forelse ($booking->assignments as $a)<p>{{ $a->crew?->name }} — {{ $a->role }} · @inr((int)$a->payout_paise)</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('photographer.bookings.assignments.store', $booking) }}">
@csrf
<div class="row">
<div><label for="crew_id">{{ __('photographer.crew_member') }}</label><select id="crew_id" name="crew_id" required>@foreach ($crew as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
<div><label for="role">{{ __('photographer.role') }}</label><input id="role" name="role" required maxlength="80"></div>
<div><label for="payout">{{ __('photographer.payout') }}</label><input id="payout" type="number" step="0.01" min="0" name="payout"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('photographer.assign_crew') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('photographer.deliverables') }}</h2>
@foreach ($deliverables as $d)
<div style="display:flex;gap:.6rem;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--line);padding:.4rem 0">
<strong>{{ __('photographer.dstage_'.$d->stage) }}</strong>
@if (in_array($d->stage, $overdueIds))<span class="bad">{{ __('photographer.overdue') }}</span>@endif
<span class="muted">{{ __('photographer.due_on') }}: {{ $d->due_on?->format('d/m/Y') ?? '—' }} · {{ __('photographer.done_on') }}: {{ $d->done_on?->format('d/m/Y') ?? '—' }}</span>
<form method="post" action="{{ route('photographer.bookings.deliverables.due', [$booking, $d]) }}" style="display:flex;gap:.3rem">@csrf<input type="date" name="due_on" value="{{ $d->due_on?->toDateString() }}" aria-label="{{ __('photographer.due_on') }}"><button class="btn secondary">{{ __('photographer.save_due') }}</button></form>
@if (!$d->done_on)<form method="post" action="{{ route('photographer.bookings.deliverables.advance', [$booking, $d]) }}">@csrf<button class="btn secondary">{{ __('photographer.mark_done') }}</button></form>@endif
</div>
@endforeach
</div>

<div class="card">
<h2>{{ __('photographer.gallery_url') }}</h2>
<form method="post" action="{{ route('photographer.bookings.gallery', $booking) }}">
@csrf
<div class="row">
<div><label for="gallery_url">{{ __('photographer.gallery_url') }}</label><input id="gallery_url" name="gallery_url" type="url" maxlength="500" value="{{ old('gallery_url', $booking->gallery_url) }}"></div>
<div><label for="approval_status">{{ __('photographer.approval_status') }}</label><input id="approval_status" name="approval_status" maxlength="100" value="{{ old('approval_status', $booking->approval_status) }}"></div>
</div>
<label for="revision_notes">{{ __('photographer.revision_notes') }}</label>
<textarea id="revision_notes" name="revision_notes" rows="3">{{ old('revision_notes', $booking->revision_notes) }}</textarea>
<div class="actions"><button class="btn secondary">{{ __('photographer.save_gallery') }}</button></div>
</form>
</div>

<div class="card">
<h2>{{ __('photographer.expenses') }}</h2>
<p class="muted">{{ __('photographer.expense_note') }}</p>
@forelse ($booking->expenses as $e)<p>{{ $e->label }} · @inr((int)$e->amount_paise) · {{ $e->spent_on?->format('d/m/Y') }}</p>@empty <p class="muted">{{ __('messages.nothing_yet') }}</p> @endforelse
<form method="post" action="{{ route('photographer.bookings.expenses.store', $booking) }}">
@csrf
<div class="row">
<div><label for="label">{{ __('photographer.label') }}</label><input id="label" name="label" required maxlength="255"></div>
<div><label for="amount">{{ __('photographer.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="party_id">{{ __('photographer.vendor') }}</label><select id="party_id" name="party_id"><option value="">—</option>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="spent_on">{{ __('photographer.spent_on') }}</label><input id="spent_on" type="date" name="spent_on" required value="{{ today()->toDateString() }}"></div>
<div><label for="method">{{ __('photographer.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('photographer.add_expense') }}</button></div>
</form>
<h3>{{ __('photographer.profit_title') }}</h3>
<p>{{ __('photographer.invoiced') }} @inr((int)$profit['invoiced_paise']) · {{ __('photographer.costs') }} @inr((int)$profit['costs_paise']) ({{ __('photographer.payouts') }} @inr((int)($profit['payouts_paise'] ?? 0))) · <strong>{{ __('photographer.profit') }} @inr((int)$profit['profit_paise'])</strong></p>
</div>

<p><a href="{{ route('photographer.bookings.index') }}">{{ __('messages.cancel') }}</a></p>
@endsection
