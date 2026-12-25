@extends('layouts.app')
@section('title', __('driving_school.vehicles'))
@section('content')
@php($canManage = auth()->user()?->hasPermission('driving_school.manage'))
<h1>{{ __('driving_school.vehicles') }}</h1>
@if ($canManage)
<form class="card" method="post" action="{{ route('driving-school.vehicles.store') }}">
    @csrf
    <div class="row">
        <div><label for="registration_number">{{ __('driving_school.registration_number') }}</label><input id="registration_number" name="registration_number" maxlength="20" required value="{{ old('registration_number') }}">@error('registration_number')<p class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="description">{{ __('driving_school.vehicle_description') }}</label><input id="description" name="description" maxlength="120" value="{{ old('description') }}"></div>
    </div>
    <button class="btn">{{ __('messages.save') }}</button>
</form>
@endif
<div class="table-scroll"><table><thead><tr><th>{{ __('driving_school.registration_number') }}</th><th>{{ __('driving_school.vehicle_description') }}</th><th>{{ __('messages.status') }}</th>@if ($canManage)<th>{{ __('messages.actions') }}</th>@endif</tr></thead><tbody>
@forelse ($vehicles as $vehicle)
    <tr><td>{{ $vehicle->registration_number }}</td><td>{{ $vehicle->description ?? '—' }}</td><td>{{ $vehicle->active ? __('driving_school.active') : __('driving_school.inactive') }}</td>@if ($canManage)<td><form method="post" action="{{ route('driving-school.vehicles.toggle', $vehicle) }}">@csrf<button class="btn secondary">{{ $vehicle->active ? __('driving_school.deactivate') : __('driving_school.activate') }}</button></form></td>@endif</tr>
@empty
    <tr><td colspan="{{ $canManage ? 4 : 3 }}">{{ __('messages.nothing_yet') }}</td></tr>
@endforelse
</tbody></table></div>
@endsection
