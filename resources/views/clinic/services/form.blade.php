@extends('layouts.app')
@section('title', $service ? __('clinic.edit_service') : __('clinic.new_service'))
@section('content')
<h1>{{ $service ? __('clinic.edit_service') : __('clinic.new_service') }}</h1>
<form class="card" method="post" action="{{ $service ? route('clinic.services.update', $service) : route('clinic.services.store') }}">
    @csrf @if ($service) @method('PUT') @endif
    <div class="row">
        <div>
            <label for="name">{{ __('clinic.service_name') }}</label>
            <input id="name" name="name" required maxlength="150" value="{{ old('name', $service?->name) }}">
        </div>
        <div>
            <label for="department_id">{{ __('clinic.department') }}</label>
            <select id="department_id" name="department_id">
                <option value="">{{ __('clinic.any_department') }}</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected((string) old('department_id', $service?->department_id) === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="price">{{ __('clinic.service_price') }}</label>
            <input id="price" name="price" type="number" step="0.01" min="0" required value="{{ old('price', $service ? \App\Support\Money::rupees($service->price_paise) : '') }}">
        </div>
        <div>
            <label for="gst_rate">{{ __('clinic.service_gst') }}</label>
            <select id="gst_rate" name="gst_rate">
                @foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)
                    <option value="{{ $g }}" @selected((float) old('gst_rate', $service?->gst_rate ?? '0') === (float) $g)>{{ $g }}%</option>
                @endforeach
            </select>
        </div>
    </div>
    <label for="description">{{ __('clinic.service_description') }}</label>
    <textarea id="description" name="description" rows="3" maxlength="2000">{{ old('description', $service?->description) }}</textarea>
    <div class="row">
        <div>
            <label for="sort_order">{{ __('clinic.sort_order') }}</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $service?->sort_order ?? 0) }}">
        </div>
        <div>
            <label for="is_active">{{ __('clinic.active') }}</label>
            <input type="hidden" name="is_active" value="0">
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:400"><input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $service?->is_active ?? true))> {{ __('clinic.active') }}</label>
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.services.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
