@extends('layouts.app')
@section('title', $worker ? __('builder.edit_worker') : __('builder.add_worker'))
@section('content')
<h1>{{ $worker ? __('builder.edit_worker') : __('builder.add_worker') }}</h1>
<form class="card" method="post" action="{{ $worker ? route('builder.workers.update', $worker) : route('builder.workers.store') }}">
@csrf @if ($worker) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('builder.name') }}</label><input id="name" name="name" required maxlength="150" value="{{ old('name', $worker?->name) }}"></div>
<div><label for="phone">{{ __('builder.phone') }}</label><input id="phone" name="phone" maxlength="20" value="{{ old('phone', $worker?->phone) }}"></div>
<div><label for="default_rate">{{ __('builder.default_rate') }}</label><input id="default_rate" type="number" step="0.01" min="0" name="default_rate" value="{{ old('default_rate', $worker ? \App\Support\Money::rupees((int)$worker->default_rate_paise) : '') }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('builder.workers.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
