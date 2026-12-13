@extends('layouts.app')
@section('title', $service ? __('salon.edit_service') : __('salon.add_service'))
@section('content')
<h1>{{ $service ? __('salon.edit_service') : __('salon.add_service') }}</h1>
<form class="card" method="post" action="{{ $service ? route('salon.services.update', $service) : route('salon.services.store') }}">
@csrf @if ($service) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('salon.service_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $service?->name) }}"></div>
<div><label for="duration_minutes">{{ __('salon.duration') }}</label><input id="duration_minutes" type="number" min="0" name="duration_minutes" required value="{{ old('duration_minutes', $service?->duration_minutes ?? 30) }}"></div>
<div><label for="price">{{ __('salon.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $service ? \App\Support\Money::rupees($service->price_paise) : '') }}"></div>
<div><label for="gst_rate">{{ __('salon.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('gst_rate', $service?->gst_rate ?? '0') === (string)$g)>{{ $g }}</option>@endforeach</select></div>
</div>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $service?->active ?? true))> {{ __('salon.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('salon.services.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
