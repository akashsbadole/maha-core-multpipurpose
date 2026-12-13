@extends('layouts.app')
@section('title', $crewMember ? __('photographer.edit_crew') : __('photographer.add_crew'))
@section('content')
<h1>{{ $crewMember ? __('photographer.edit_crew') : __('photographer.add_crew') }}</h1>
<form class="card" method="post" action="{{ $crewMember ? route('photographer.crew.update', $crewMember) : route('photographer.crew.store') }}">
@csrf @if ($crewMember) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('photographer.name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $crewMember?->name) }}"></div>
<div><label for="phone">{{ __('photographer.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $crewMember?->phone) }}"></div>
<div><label for="role_note">{{ __('photographer.role_note') }}</label><input id="role_note" name="role_note" maxlength="120" value="{{ old('role_note', $crewMember?->role_note) }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('photographer.crew.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
