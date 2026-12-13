@extends('layouts.app')
@section('title', $package ? __('events.edit_package') : __('events.add_package'))
@section('content')
<h1>{{ $package ? __('events.edit_package') : __('events.add_package') }}</h1>
<form class="card" method="post" action="{{ $package ? route('events.packages.update', $package) : route('events.packages.store') }}">
@csrf @if ($package) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('events.package_name') }}</label><input id="name" name="name" required maxlength="150" value="{{ old('name', $package?->name) }}"></div>
<div><label for="kind">{{ __('events.kind') }}</label><select id="kind" name="kind">@foreach (\App\Events\Models\Package::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $package?->kind ?? 'catering') === $k)>{{ __('events.package_kind_'.$k) }}</option>@endforeach</select></div>
<div><label for="price">{{ __('events.price_per_plate') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $package ? \App\Support\Money::rupees((int)$package->price_paise) : '') }}"></div>
</div>
<label for="includes">{{ __('events.includes') }}</label>
<textarea id="includes" name="includes" rows="3">{{ old('includes', $package?->includes) }}</textarea>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $package?->active ?? true))> {{ __('events.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('events.packages.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
