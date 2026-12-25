@extends('layouts.app')
@section('title', __('messages.edit_payment'))
@section('content')
<h1>{{ __('messages.edit_payment') }} — {{ $party->name }}</h1>

<form class="card" method="post" action="{{ route('payments.update', $payment) }}">
    @csrf
    @method('PUT')
    <div class="row">
        <div>
            <label for="amount">{{ __('messages.amount') }} (₹)</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', \App\Support\Money::rupees($payment->amount_paise)) }}" required autofocus @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror>
            @error('amount')<p id="amount-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="method">{{ __('messages.method') }}</label>
            <select id="method" name="method" @error('method') aria-invalid="true" aria-describedby="method-error" @enderror>
                @foreach (\App\Models\Payment::METHODS as $m)
                    <option value="{{ $m }}" @selected(old('method', $payment->method) === $m)>{{ __('messages.method_' . $m) }}</option>
                @endforeach
            </select>
            @error('method')<p id="method-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="paid_on">{{ __('messages.paid_on') }}</label>
            <input id="paid_on" name="paid_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('paid_on', $payment->paid_on->toDateString()) }}" required @error('paid_on') aria-invalid="true" aria-describedby="paid_on-error" @enderror>
            @error('paid_on')<p id="paid_on-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <label for="reference">{{ __('messages.reference') }}</label>
    <input id="reference" name="reference" value="{{ old('reference', $payment->reference) }}" maxlength="60" @error('reference') aria-invalid="true" aria-describedby="reference-error" @enderror>
    @error('reference')<p id="reference-error" class="bad" role="alert">{{ $message }}</p>@enderror

    <label for="invoice_id">{{ __('messages.pay_for_invoice') }}</label>
    <select id="invoice_id" name="invoice_id" @error('invoice_id') aria-invalid="true" aria-describedby="invoice_id-error" @enderror>
        <option value="">—</option>
        @foreach ($openInvoices as $i)
            <option value="{{ $i->id }}" @selected((int) old('invoice_id', $selectedInvoiceId ?? null) === $i->id)>{{ $i->number }} · {{ __('messages.due') }} {{ \App\Support\Money::inr($i->duePaise()) }}</option>
        @endforeach
    </select>
    @error('invoice_id')<p id="invoice_id-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="muted">{{ __('messages.auto_allocate_hint') }}</div>

    <label for="notes">{{ __('messages.notes') }}</label>
    <textarea id="notes" name="notes" rows="2" maxlength="500" @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes', $payment->notes) }}</textarea>
    @error('notes')<p id="notes-error" class="bad" role="alert">{{ $message }}</p>@enderror

    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('payments.index', $party) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>

@if (auth()->user()?->hasPermission('payments.delete'))
<form method="post" action="{{ route('payments.destroy', $payment) }}" onsubmit="return confirm(@js(__('messages.payment_delete_confirm')))">
    @csrf @method('DELETE')
    <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.delete') }}</button>
</form>
@endif
@endsection
