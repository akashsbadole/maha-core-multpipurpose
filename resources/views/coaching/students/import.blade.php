@extends('layouts.app')
@section('title', __('coaching.import_title'))
@section('content')
<h1>{{ __('coaching.import_title') }}</h1>
<p class="muted">{{ __('coaching.import_hint') }}</p>
@if (session('import_errors'))
<div class="card"><p class="bad">@foreach (session('import_errors') as $e){{ $e }}<br>@endforeach</p></div>
@endif
<form class="card" method="post" action="{{ route('coaching.students.import.store') }}">
@csrf
<label for="rows">{{ __('coaching.import_title') }}</label>
<textarea id="rows" name="rows" rows="10" required>{{ old('rows') }}</textarea>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('coaching.students.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
