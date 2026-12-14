@extends('layouts.app')
@section('title', __('support.new_ticket'))
@section('content')
<h1>{{ __('support.new_ticket') }}</h1>
<p class="muted">{{ __('support.subtitle') }}</p>
<form class="card" method="post" action="{{ route('support.store') }}">
@csrf
<div class="row">
<div><label for="subject">{{ __('support.subject') }}</label><input id="subject" name="subject" required maxlength="150" value="{{ old('subject') }}"></div>
<div><label for="category">{{ __('support.category') }}</label><select id="category" name="category">@foreach ($categories as $c)<option value="{{ $c }}" @selected(old('category', 'general') === $c)>{{ __('support.category_'.$c) }}</option>@endforeach</select></div>
<div><label for="priority">{{ __('support.priority') }}</label><select id="priority" name="priority">@foreach ($priorities as $p)<option value="{{ $p }}" @selected(old('priority', 'normal') === $p)>{{ __('support.priority_'.$p) }}</option>@endforeach</select></div>
</div>
<label for="body">{{ __('support.body') }}</label>
<textarea id="body" name="body" rows="5" required>{{ old('body') }}</textarea>
<div class="actions"><button class="btn">{{ __('support.reply') }}</button><a class="btn secondary" href="{{ route('support.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
