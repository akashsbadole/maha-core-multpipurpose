@extends('layouts.app')
@section('title', $trip ? __('transport.edit_trip') : __('transport.add_trip'))
@section('content')
<h1>{{ $trip ? __('transport.edit_trip') : __('transport.add_trip') }}</h1>
<form class="card" method="post" action="{{ $trip ? route('transport.trips.update', $trip) : route('transport.trips.store') }}">
@csrf @if ($trip) @method('PUT') @endif
<div class="row">
<div><label for="vehicle_id">{{ __('transport.trip_vehicle') }}</label><select id="vehicle_id" name="vehicle_id" required>@foreach ($vehicles as $v)<option value="{{ $v->id }}" @selected((int) old('vehicle_id', $trip?->vehicle_id) === $v->id)>{{ $v->registration }}</option>@endforeach</select></div>
<div><label for="driver_id">{{ __('transport.trip_driver') }}</label><select id="driver_id" name="driver_id"><option value="">—</option>@foreach ($drivers as $d)<option value="{{ $d->id }}" @selected((int) old('driver_id', $trip?->driver_id) === $d->id)>{{ $d->name }}</option>@endforeach</select></div>
<div><label for="started_on">{{ __('transport.started_on') }}</label><input id="started_on" type="date" name="started_on" required value="{{ old('started_on', $trip?->started_on?->toDateString() ?? today()->toDateString()) }}"></div>
<div><label for="status">{{ __('transport.trip_status') }}</label><select id="status" name="status">@foreach (\App\Transport\Models\Trip::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $trip?->status ?? 'loading') === $s)>{{ __('transport.status_'.$s) }}</option>@endforeach</select></div>
</div>
<label for="route_note">{{ __('transport.route_note') }}</label><input id="route_note" name="route_note" maxlength="255" value="{{ old('route_note', $trip?->route_note) }}">
<div class="row">
<div><label for="distance_km">{{ __('transport.distance_km') }}</label><input id="distance_km" type="number" step="0.01" min="0" name="distance_km" value="{{ old('distance_km', $trip?->distance_km) }}"></div>
<div><label for="fuel_litres">{{ __('transport.fuel_litres') }}</label><input id="fuel_litres" type="number" step="0.001" min="0" name="fuel_litres" value="{{ old('fuel_litres', $trip?->fuel_litres) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('transport.trips.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
