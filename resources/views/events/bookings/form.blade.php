@extends('layouts.app')
@section('title', __('events.add_booking'))
@section('content')
<h1>{{ __('events.add_booking') }}</h1>
<form class="card" method="post" action="{{ route('events.bookings.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('events.customer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div><label for="resource_id">{{ __('events.resource_name') }}</label><select id="resource_id" name="resource_id" required>@foreach ($resources as $r)<option value="{{ $r->id }}" @selected((int) old('resource_id') === $r->id)>{{ $r->name }}</option>@endforeach</select></div>
<div><label for="title">{{ __('events.title') }}</label><input id="title" name="title" required maxlength="200" value="{{ old('title') }}"></div>
<div><label for="event_kind">{{ __('events.event_kind') }}</label><input id="event_kind" name="event_kind" maxlength="60" value="{{ old('event_kind') }}"></div>
</div>
<div class="row">
<div><label for="date_from">{{ __('events.date_from') }}</label><input id="date_from" type="date" name="date_from" required value="{{ old('date_from') }}"></div>
<div><label for="date_to">{{ __('events.date_to') }}</label><input id="date_to" type="date" name="date_to" value="{{ old('date_to') }}"></div>
<div><label for="slot">{{ __('events.slot') }}</label><select id="slot" name="slot">@foreach (\App\Events\Models\Booking::SLOTS as $s)<option value="{{ $s }}" @selected(old('slot') === $s)>{{ __('events.slot_'.$s) }}</option>@endforeach</select></div>
<div><label for="stage">{{ __('events.stage') }}</label><select id="stage" name="stage">@foreach (['enquiry','tentative','confirmed'] as $s)<option value="{{ $s }}" @selected(old('stage','enquiry') === $s)>{{ __('events.stage_'.$s) }}</option>@endforeach</select></div>
<div><label for="hold_expires_on">{{ __('events.hold_expires_on') }}</label><input id="hold_expires_on" type="date" name="hold_expires_on" value="{{ old('hold_expires_on') }}"></div>
</div>
<div class="row">
<div><label for="deposit">{{ __('events.deposit') }}</label><input id="deposit" type="number" step="0.01" min="0" name="deposit" value="{{ old('deposit') }}"></div>
<div><label for="retained_pct">{{ __('events.retained_pct') }}</label><input id="retained_pct" type="number" step="0.01" min="0" max="100" name="retained_pct" value="{{ old('retained_pct', 0) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('events.bookings.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
