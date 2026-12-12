@extends('layouts.app')
@section('title', __('pharmacy.add_stock'))
@section('content')
<h1>{{ __('pharmacy.add_stock') }}</h1>

@if ($products->isEmpty())
    <div class="flash err" role="alert">{{ __('pharmacy.add_product_first') }} <a href="{{ route('pharmacy.products.create') }}">{{ __('pharmacy.add_product') }}</a></div>
@endif

<form class="card" method="post" action="{{ route('pharmacy.stock.store') }}">
    @csrf
    <label for="product_id">{{ __('pharmacy.medicine') }}</label>
    <select id="product_id" name="product_id" required>
        <option value="">—</option>
        @foreach ($products as $p)
            <option value="{{ $p->id }}" @selected((int) old('product_id', $selected) === $p->id)>{{ $p->name }}</option>
        @endforeach
    </select>
    <div class="row">
        <div>
            <label for="batch_no">{{ __('pharmacy.batch_no') }}</label>
            <input id="batch_no" name="batch_no" required maxlength="30" value="{{ old('batch_no') }}">
        </div>
        <div>
            <label for="expiry">{{ __('pharmacy.expiry') }}</label>
            <input id="expiry" name="expiry" type="month" required value="{{ old('expiry') }}">
        </div>
        <div>
            <label for="qty">{{ __('pharmacy.qty_received') }}</label>
            <input id="qty" name="qty" type="number" min="1" step="1" required value="{{ old('qty') }}">
        </div>
    </div>
    <div class="row">
        <div>
            <label for="mrp">{{ __('pharmacy.mrp') }}</label>
            <input id="mrp" name="mrp" type="number" min="0.01" step="0.01" required value="{{ old('mrp') }}">
        </div>
        <div>
            <label for="purchase_price">{{ __('pharmacy.purchase_price') }}</label>
            <input id="purchase_price" name="purchase_price" type="number" min="0" step="0.01" value="{{ old('purchase_price') }}">
        </div>
    </div>
    <p class="muted">{{ __('pharmacy.same_batch_hint') }}</p>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('pharmacy.stock.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
