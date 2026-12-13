@extends('layouts.app')
@section('title', __('dairy.add_farmer'))
@section('content')
<h1>{{ __('dairy.add_farmer') }}</h1>
<form class="card" method="post" action="{{ route('dairy.farmers.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('dairy.farmer') }}</label><select id="party_id" name="party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id') === $p->id)>{{ $p->name }}</option>@endforeach
</select></div>
<div><label for="name">{{ __('dairy.farmer_name') }}</label><input id="name" name="name" maxlength="120" value="{{ old('name') }}"></div>
<div><label for="phone">{{ __('dairy.farmer_phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone') }}"></div>
<div><label for="code">{{ __('dairy.code') }}</label><input id="code" name="code" required maxlength="30" value="{{ old('code') }}"></div>
<div><label for="village">{{ __('dairy.village') }}</label><input id="village" name="village" maxlength="120" value="{{ old('village') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('dairy.farmers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
