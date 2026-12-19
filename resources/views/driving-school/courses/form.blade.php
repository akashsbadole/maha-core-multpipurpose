@extends('layouts.app')
@section('title', $course ? __('driving_school.edit_course') : __('driving_school.new_course'))
@section('content')
<h1>{{ $course ? __('driving_school.edit_course') : __('driving_school.new_course') }}</h1>
<form class="card" method="post" action="{{ $course ? route('driving-school.courses.update', $course) : route('driving-school.courses.store') }}">
    @csrf
    @if ($course) @method('PUT') @endif
    <label for="name">{{ __('driving_school.course_name') }}</label>
    <input id="name" name="name" maxlength="120" required value="{{ old('name', $course?->name) }}">
    @error('name')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div><label for="included_lessons">{{ __('driving_school.included_lessons') }}</label><input id="included_lessons" name="included_lessons" type="number" min="1" max="1000" required value="{{ old('included_lessons', $course?->included_lessons ?? 10) }}">@error('included_lessons')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="validity_days">{{ __('driving_school.validity_days') }}</label><input id="validity_days" name="validity_days" type="number" min="0" max="3650" value="{{ old('validity_days', $course?->validity_days ?? 0) }}">@error('validity_days')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="price">{{ __('driving_school.price') }}</label><input id="price" name="price" type="number" step="0.01" min="0" required value="{{ old('price', $course ? \App\Support\Money::rupees($course->price_paise) : '') }}">@error('price')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <div class="row">
        <div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate" required>@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $rate)<option value="{{ $rate }}" @selected(old('gst_rate', $course?->gst_rate ?? '0') == $rate)>{{ $rate }}%</option>@endforeach</select>@error('gst_rate')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="sac_code">{{ __('driving_school.sac_code') }}</label><input id="sac_code" name="sac_code" inputmode="numeric" pattern="\d{4}(\d{2}){0,2}" maxlength="8" required value="{{ old('sac_code', $course?->sac_code) }}">@error('sac_code')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <p class="muted">{{ __('driving_school.gst_note') }}</p>
    <div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('driving-school.courses.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
