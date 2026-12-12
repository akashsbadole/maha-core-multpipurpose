@extends('layouts.app')
@section('title', $item ? __('retail.edit_item') : __('retail.add_item'))
@section('content')
<h1>{{ $item ? __('retail.edit_item') : __('retail.add_item') }}</h1>
<form class="card" method="post" action="{{ $item ? route('retail.items.update', $item) : route('retail.items.store') }}">
    @csrf
    @if ($item) @method('PUT') @endif
    <label for="name">{{ __('messages.name') }}</label>
    <input id="name" name="name" required maxlength="150" value="{{ old('name', $item?->name) }}">
    <div class="row">
        <div>
            <label for="unit">{{ __('retail.unit') }}</label>
            <select id="unit" name="unit">
                @foreach (\App\Retail\Models\Item::UNITS as $u)
                    <option value="{{ $u }}" @selected(old('unit', $item?->unit ?? 'pcs') === $u)>{{ __('retail.unit_' . $u) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="rate">{{ __('messages.rate') }}</label>
            <input id="rate" name="rate" type="number" step="0.01" min="0" required value="{{ old('rate', $item ? \App\Support\Money::rupees($item->rate_paise) : '') }}">
        </div>
        <div>
            <label for="gst_rate">{{ __('messages.gst_percent') }}</label>
            <select id="gst_rate" name="gst_rate">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)
                    <option value="{{ $g }}" @selected((string) old('gst_rate', $item ? (string) (float) $item->gst_rate : '0') === $g)>{{ $g }}%</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="muted">{{ __('retail.item_note') }}</p>
    <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="active" value="1" style="width:auto" @checked(old('active', $item?->active ?? true))> {{ __('society.active') }}</label>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('retail.items.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
