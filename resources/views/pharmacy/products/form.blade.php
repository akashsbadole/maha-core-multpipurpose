@extends('layouts.app')
@section('title', $product ? __('pharmacy.edit_product') : __('pharmacy.add_product'))
@section('content')
<h1>{{ $product ? __('pharmacy.edit_product') : __('pharmacy.add_product') }}</h1>
<form class="card" method="post" action="{{ $product ? route('pharmacy.products.update', $product) : route('pharmacy.products.store') }}">
    @csrf
    @if ($product) @method('PUT') @endif
    <label for="name">{{ __('pharmacy.medicine') }}</label>
    <input id="name" name="name" required maxlength="150" value="{{ old('name', $product?->name) }}" placeholder="Paracetamol 500mg">
    <div class="row">
        <div>
            <label for="unit">{{ __('pharmacy.unit') }}</label>
            <select id="unit" name="unit">
                @foreach (\App\Pharmacy\Models\Product::UNITS as $u)
                    <option value="{{ $u }}" @selected(old('unit', $product?->unit ?? 'strip') === $u)>{{ __('pharmacy.unit_' . $u) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gst_rate">{{ __('messages.gst_percent') }}</label>
            <select id="gst_rate" name="gst_rate">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)
                    <option value="{{ $g }}" @selected((string) old('gst_rate', $product ? (string) (float) $product->gst_rate : '5') === $g)>{{ $g }}%</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="reorder_level">{{ __('pharmacy.reorder_level') }}</label>
            <input id="reorder_level" name="reorder_level" type="number" min="0" step="1" value="{{ old('reorder_level', $product?->reorder_level ?? 0) }}">
        </div>
    </div>
    <p class="muted">{{ __('pharmacy.gst_note') }}</p>
    <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="active" value="1" style="width:auto" @checked(old('active', $product?->active ?? true))> {{ __('society.active') }}</label>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('pharmacy.products.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
