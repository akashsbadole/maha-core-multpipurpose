@extends('layouts.app')
@section('title', __('builder.add_project'))
@section('content')
<h1>{{ __('builder.add_project') }}</h1>
<form class="card" method="post" action="{{ route('builder.projects.store') }}">
@csrf
<div class="row">
<div><label for="name">{{ __('builder.project_name') }}</label><input id="name" name="name" required maxlength="200" value="{{ old('name') }}"></div>
<div><label for="client_party_id">{{ __('builder.client') }}</label><select id="client_party_id" name="client_party_id"><option value="">—</option>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('client_party_id') === $p->id)>{{ $p->name }}</option>@endforeach
</select></div>
<div><label for="contract">{{ __('builder.contract') }}</label><input id="contract" type="number" step="0.01" min="0" name="contract" value="{{ old('contract') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('builder.projects.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
