@extends('layouts.app')
@section('title', $staffMember ? __('salon.edit_staff') : __('salon.add_staff'))
@section('content')
<h1>{{ $staffMember ? __('salon.edit_staff') : __('salon.add_staff') }}</h1>
<form class="card" method="post" action="{{ $staffMember ? route('salon.staff.update', $staffMember) : route('salon.staff.store') }}">
@csrf @if ($staffMember) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('salon.staff_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $staffMember?->name) }}"></div>
<div><label for="phone">{{ __('salon.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $staffMember?->phone) }}"></div>
<div><label for="commission_pct">{{ __('salon.commission_pct') }}</label><input id="commission_pct" type="number" step="0.01" min="0" max="100" name="commission_pct" value="{{ old('commission_pct', $staffMember?->commission_pct ?? 0) }}"></div>
</div>
<label for="working_hours">{{ __('salon.working_hours') }}</label>
<input id="working_hours" name="working_hours" maxlength="1000" value="{{ old('working_hours', $staffMember?->working_hours) }}">
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('salon.staff.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
