@extends('layouts.app')
@section('title', $package ? __('photographer.edit_package') : __('photographer.add_package'))
@section('content')
<h1>{{ $package ? __('photographer.edit_package') : __('photographer.add_package') }}</h1>
<form class="card" method="post" action="{{ $package ? route('photographer.packages.update', $package) : route('photographer.packages.store') }}">
@csrf @if ($package) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('photographer.name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $package?->name) }}"></div>
<div><label for="price">{{ __('photographer.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $package ? \App\Support\Money::rupees($package->price_paise) : '') }}"></div>
<div><label for="gst_rate">{{ __('photographer.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('gst_rate', $package?->gst_rate ?? '0') === (string)$g)>{{ $g }}</option>@endforeach</select></div>
</div>
<label for="includes">{{ __('photographer.includes') }}</label>
<textarea id="includes" name="includes" rows="3">{{ old('includes', $package?->includes) }}</textarea>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $package?->active ?? true))> {{ __('photographer.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('photographer.packages.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
