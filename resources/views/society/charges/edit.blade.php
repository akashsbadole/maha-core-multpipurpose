@extends('layouts.app')
@section('title', __('society.edit_charge'))
@section('content')
<h1>{{ __('society.edit_charge') }}</h1>

<form class="card" method="post" action="{{ route('society.charges.update', $head) }}">
    @csrf
    @method('PUT')
    <div class="row">
        <div>
            <label for="name">{{ __('messages.name') }}</label>
            <input id="name" name="name" required maxlength="80" value="{{ old('name', $head->name) }}" placeholder="{{ __('society.charge_placeholder') }}">
        </div>
        <div>
            <label for="calc_type">{{ __('society.calc_type') }}</label>
            <select id="calc_type" name="calc_type">
                @foreach (\App\Society\Models\ChargeHead::TYPES as $t)
                    <option value="{{ $t }}" @selected(old('calc_type', $head->calc_type) === $t)>{{ __('society.calc_' . $t) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="amount">{{ __('society.amount_or_rate') }}</label>
            <input id="amount" name="amount" type="number" step="0.01" min="0.01" required value="{{ old('amount', \App\Support\Money::rupees($head->amount_paise)) }}">
        </div>
        <div>
            <label for="gst_rate">{{ __('messages.gst_percent') }}</label>
            <select id="gst_rate" name="gst_rate">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)
                    <option value="{{ $g }}" @selected(old('gst_rate', (string) $head->gst_rate) === $g || (is_numeric($g) && (float) old('gst_rate', $head->gst_rate) === (float) $g))>{{ $g }}%</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted">{{ __('society.gst_note') }}</p>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('society.charges.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
