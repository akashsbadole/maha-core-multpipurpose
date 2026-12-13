@extends('layouts.app')
@section('title', $driver ? __('transport.edit_driver') : __('transport.add_driver'))
@section('content')
<h1>{{ $driver ? __('transport.edit_driver') : __('transport.add_driver') }}</h1>
<form class="card" method="post" action="{{ $driver ? route('transport.drivers.update', $driver) : route('transport.drivers.store') }}">
@csrf @if ($driver) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('transport.driver_name') }}</label><input id="name" name="name" required maxlength="100" value="{{ old('name', $driver?->name) }}"></div>
<div><label for="phone">{{ __('transport.driver_phone') }}</label><input id="phone" name="phone" required maxlength="20" value="{{ old('phone', $driver?->phone) }}"></div>
<div><label for="licence_no">{{ __('transport.licence_no') }}</label><input id="licence_no" name="licence_no" maxlength="50" value="{{ old('licence_no', $driver?->licence_no) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('transport.drivers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
