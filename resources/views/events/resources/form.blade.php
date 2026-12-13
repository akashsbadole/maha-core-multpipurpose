@extends('layouts.app')
@section('title', $resource ? __('events.edit_resource') : __('events.add_resource'))
@section('content')
<h1>{{ $resource ? __('events.edit_resource') : __('events.add_resource') }}</h1>
<form class="card" method="post" action="{{ $resource ? route('events.resources.update', $resource) : route('events.resources.store') }}">
@csrf @if ($resource) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('events.resource_name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $resource?->name) }}"></div>
<div><label for="kind">{{ __('events.kind') }}</label><select id="kind" name="kind">@foreach (\App\Events\Models\Resource::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $resource?->kind ?? 'hall') === $k)>{{ __('events.kind_'.$k) }}</option>@endforeach</select></div>
<div><label for="capacity">{{ __('events.capacity') }}</label><input id="capacity" type="number" min="0" name="capacity" value="{{ old('capacity', $resource?->capacity) }}"></div>
</div>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $resource?->active ?? true))> {{ __('events.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('events.resources.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
