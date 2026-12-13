@extends('layouts.app')
@section('title', $property ? __('broker.edit_property') : __('broker.add_property'))
@section('content')
<h1>{{ $property ? __('broker.edit_property') : __('broker.add_property') }}</h1>
<form class="card" method="post" action="{{ $property ? route('broker.properties.update', $property) : route('broker.properties.store') }}">
@csrf @if ($property) @method('PUT') @endif
<div class="row">
<div><label for="title">{{ __('broker.title') }}</label><input id="title" name="title" required maxlength="200" value="{{ old('title', $property?->title) }}"></div>
<div><label for="owner_name">{{ __('broker.owner_name') }}</label><input id="owner_name" name="owner_name" required maxlength="120" value="{{ old('owner_name', $property?->owner_name) }}"></div>
<div><label for="owner_phone">{{ __('broker.owner_phone') }}</label><input id="owner_phone" name="owner_phone" maxlength="20" value="{{ old('owner_phone', $property?->owner_phone) }}"></div>
</div>
<div class="row">
<div><label for="locality">{{ __('broker.locality') }}</label><input id="locality" name="locality" maxlength="120" value="{{ old('locality', $property?->locality) }}"></div>
<div><label for="bhk">{{ __('broker.bhk') }}</label><input id="bhk" name="bhk" maxlength="20" value="{{ old('bhk', $property?->bhk) }}"></div>
<div><label for="size_sqft">{{ __('broker.size_sqft') }}</label><input id="size_sqft" type="number" step="0.01" min="0" name="size_sqft" value="{{ old('size_sqft', $property?->size_sqft) }}"></div>
<div><label for="price">{{ __('broker.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $property ? \App\Support\Money::rupees((int)$property->price_paise) : '') }}"></div>
</div>
<div class="row">
<div><label for="kind">{{ __('broker.kind') }}</label><select id="kind" name="kind">@foreach (\App\Broker\Models\Property::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $property?->kind ?? 'sale') === $k)>{{ __('broker.kind_'.$k) }}</option>@endforeach</select></div>
<div><label for="status">{{ __('messages.status') }}</label><select id="status" name="status">@foreach (\App\Broker\Models\Property::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $property?->status ?? 'available') === $s)>{{ __('broker.pstatus_'.$s) }}</option>@endforeach</select></div>
<div><label for="photo_url">{{ __('broker.photo_url') }}</label><input id="photo_url" name="photo_url" maxlength="500" value="{{ old('photo_url', $property?->photo_url) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('broker.properties.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
