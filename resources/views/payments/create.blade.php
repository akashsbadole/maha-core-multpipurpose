@extends('layouts.app')
@section('title', __('messages.receive_payment'))
@section('content')
<h1>{{ __('messages.receive_payment') }} — {{ $party->name }}</h1>

<form class="card" method="post" action="{{ route('payments.store', $party) }}">
    @csrf
    <div class="row">
        <div>
            <label for="amount">{{ __('messages.amount') }} (₹)</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required autofocus>
        </div>
        <div>
            <label for="method">{{ __('messages.method') }}</label>
            <select id="method" name="method">
                @foreach (\App\Models\Payment::METHODS as $m)
                    <option value="{{ $m }}" @selected(old('method', 'cash') === $m)>{{ __('messages.method_' . $m) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="paid_on">{{ __('messages.paid_on') }}</label>
            <input id="paid_on" name="paid_on" type="date" max="{{ now()->toDateString() }}" value="{{ old('paid_on', now()->toDateString()) }}" required>
        </div>
    </div>
    <label for="reference">{{ __('messages.reference') }}</label>
    <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="60">

    @if ($openInvoices->isNotEmpty())
        <label for="invoice_id">{{ __('messages.pay_for_invoice') }}</label>
        <select id="invoice_id" name="invoice_id">
            <option value="">—</option>
            @foreach ($openInvoices as $i)
                <option value="{{ $i->id }}" @selected((int) old('invoice_id') === $i->id)>{{ $i->number }} · {{ __('messages.due') }} {{ \App\Support\Money::inr($i->duePaise()) }}</option>
            @endforeach
        </select>
        <div class="muted">{{ __('messages.auto_allocate_hint') }}</div>
    @endif

    <label for="notes">{{ __('messages.notes') }}</label>
    <textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea>

    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('parties.show', $party) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
