@extends('layouts.app')
@section('title', __('pharmacy.edit_stock'))
@section('content')
<h1>{{ __('pharmacy.edit_stock') }}</h1>
<p class="muted">{{ __('pharmacy.medicine') }}: {{ $batch->product->name }}</p>

@if ($hasSales)
    <div class="flash err" role="alert">{{ __('pharmacy.batch_sold_locked') }}</div>
@endif

<form class="card" method="post" action="{{ route('pharmacy.stock.update', $batch) }}">
    @csrf
    @method('PUT')
    <div class="row">
        <div>
            <label for="batch_no">{{ __('pharmacy.batch_no') }}</label>
            <input id="batch_no" name="batch_no" required maxlength="30" value="{{ old('batch_no', $batch->batch_no) }}" @if ($hasSales) readonly @endif>
        </div>
        <div>
            <label for="expiry">{{ __('pharmacy.expiry') }}</label>
            <input id="expiry" name="expiry" type="month" required value="{{ old('expiry', $batch->expiry_date->format('Y-m')) }}" @if ($hasSales) readonly @endif>
        </div>
        <div>
            <label for="qty">{{ __('pharmacy.qty_in_stock') }}</label>
            <input id="qty" name="qty" type="number" min="0" step="1" required value="{{ old('qty', $batch->qty_in_stock) }}" @if ($hasSales) readonly @endif>
        </div>
    </div>
    <div class="row">
        <div>
            <label for="mrp">{{ __('pharmacy.mrp') }}</label>
            <input id="mrp" name="mrp" type="number" min="0.01" step="0.01" required value="{{ old('mrp', \App\Support\Money::rupees($batch->mrp_paise)) }}">
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('pharmacy.stock.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
