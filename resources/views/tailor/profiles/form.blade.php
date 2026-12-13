@extends('layouts.app')
@section('title', __('tailor.add_profile'))
@section('content')
<h1>{{ __('tailor.add_profile') }}</h1>
<form class="card" method="get" action="{{ route('tailor.profiles.create') }}" style="margin-bottom:1rem">
<label for="gt">{{ __('tailor.garment') }}</label>
<select id="gt" name="garment_type" onchange="this.form.submit()">@foreach ($types as $t)<option value="{{ $t }}" @selected($garmentType === $t)>{{ __('tailor.garment_'.$t) }}</option>@endforeach</select>
</form>
<form class="card" method="post" action="{{ route('tailor.profiles.store') }}">
@csrf
<input type="hidden" name="garment_type" value="{{ $garmentType }}">
<div class="row">
<div><label for="party_id">{{ __('tailor.customer') }}</label><select id="party_id" name="party_id" required>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}</option>@endforeach
</select></div>
</div>
<div class="row">
@foreach ($fields as $f)
<div><label for="f_{{ $f }}">{{ __('tailor.field_'.$f) }}</label><input id="f_{{ $f }}" name="fields[{{ $f }}]" maxlength="50" value="{{ old('fields.'.$f) }}"></div>
@endforeach
</div>
<label for="design_notes">{{ __('tailor.design_notes') }}</label>
<textarea id="design_notes" name="design_notes" rows="3">{{ old('design_notes') }}</textarea>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('tailor.profiles.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
