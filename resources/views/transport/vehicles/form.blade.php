@extends('layouts.app')
@section('title', $vehicle ? __('transport.edit_vehicle') : __('transport.add_vehicle'))
@section('content')
<h1>{{ $vehicle ? __('transport.edit_vehicle') : __('transport.add_vehicle') }}</h1>
<form class="card" method="post" action="{{ $vehicle ? route('transport.vehicles.update', $vehicle) : route('transport.vehicles.store') }}">
@csrf @if ($vehicle) @method('PUT') @endif
<div class="row">
<div><label for="registration">{{ __('transport.registration') }}</label><input id="registration" name="registration" required maxlength="20" value="{{ old('registration', $vehicle?->registration) }}"></div>
<div><label for="kind">{{ __('transport.vehicle_kind') }}</label><input id="kind" name="kind" maxlength="80" value="{{ old('kind', $vehicle?->kind) }}"></div>
</div>
<div class="row">
@foreach (['insurance_on','fitness_on','permit_on','puc_on'] as $f)
<div><label for="{{ $f }}">{{ __('transport.'.$f) }}</label><input id="{{ $f }}" type="date" name="{{ $f }}" value="{{ old($f, $vehicle?->$f?->toDateString()) }}"></div>
@endforeach
</div>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $vehicle?->active ?? true))> {{ __('transport.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('transport.vehicles.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
