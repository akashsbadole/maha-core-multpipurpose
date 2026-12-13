@extends('layouts.app')
@section('title', $worker ? __('tailor.edit_worker') : __('tailor.add_worker'))
@section('content')
<h1>{{ $worker ? __('tailor.edit_worker') : __('tailor.add_worker') }}</h1>
<form class="card" method="post" action="{{ $worker ? route('tailor.workers.update', $worker) : route('tailor.workers.store') }}">
@csrf @if ($worker) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('tailor.name') }}</label><input id="name" name="name" required maxlength="120" value="{{ old('name', $worker?->name) }}"></div>
<div><label for="phone">{{ __('tailor.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $worker?->phone) }}"></div>
<div><label for="piece_rate">{{ __('tailor.piece_rate') }}</label><input id="piece_rate" type="number" step="0.01" min="0" name="piece_rate" value="{{ old('piece_rate', $worker ? \App\Support\Money::rupees($worker->piece_rate_paise) : '') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('tailor.workers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
