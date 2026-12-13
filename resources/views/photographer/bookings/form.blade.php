@extends('layouts.app')
@section('title', $booking ? __('photographer.edit_booking') : __('photographer.add_booking'))
@section('content')
<h1>{{ $booking ? __('photographer.edit_booking') : __('photographer.add_booking') }}</h1>
<form class="card" method="post" action="{{ $booking ? route('photographer.bookings.update', $booking) : route('photographer.bookings.store') }}">
@csrf
@if ($booking) @method('PUT') @endif
<div class="row">
<div><label for="party_id">{{ __('photographer.customer') }}</label>
<select id="party_id" name="party_id" required>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id', $booking?->party_id) === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+'.$p->phone.')' : '' }}</option>@endforeach
</select></div>
<div><label for="package_id">{{ __('photographer.package') }}</label>
<select id="package_id" name="package_id"><option value="">—</option>
@foreach ($packages as $p)<option value="{{ $p->id }}" @selected((int) old('package_id', $booking?->package_id) === $p->id)>{{ $p->name }}</option>@endforeach
</select></div>
<div><label for="event_kind">{{ __('photographer.event_kind') }}</label>
<select id="event_kind" name="event_kind" required>
@foreach (\App\Photographer\Models\Booking::KINDS as $k)<option value="{{ $k }}" @selected(old('event_kind', $booking?->event_kind ?? 'wedding') === $k)>{{ __('photographer.kind_'.$k) }}</option>@endforeach
</select></div>
</div>
<div class="row">
<div><label for="event_on">{{ __('photographer.event_on') }}</label><input id="event_on" type="date" name="event_on" required value="{{ old('event_on', $booking?->event_on?->toDateString()) }}"></div>
<div><label for="time_from">{{ __('photographer.time_from') }}</label><input id="time_from" type="time" name="time_from" value="{{ old('time_from', $booking?->time_from) }}"></div>
<div><label for="time_to">{{ __('photographer.time_to') }}</label><input id="time_to" type="time" name="time_to" value="{{ old('time_to', $booking?->time_to) }}"></div>
</div>
<div class="row"><div><label for="venue">{{ __('photographer.venue') }}</label><input id="venue" name="venue" maxlength="255" value="{{ old('venue', $booking?->venue) }}"></div></div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('photographer.bookings.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
