@extends('layouts.app')
@section('title', __('catalogue.log_communication'))
@section('content')
<h1>{{ __('catalogue.log_communication') }}</h1>
<form class="card" method="post" action="{{ route('catalogue.enquiries.store') }}">
@csrf
<div class="row">
<div><label for="kind">{{ __('catalogue.kind') }}</label><select id="kind" name="kind">@foreach ($kinds as $k)<option value="{{ $k }}" @selected(old('kind', 'enquiry') === $k)>{{ __('catalogue.kind_'.$k) }}</option>@endforeach</select></div>
<div><label for="catalogue_entry_id">{{ __('catalogue.entry') }}</label><select id="catalogue_entry_id" name="catalogue_entry_id"><option value="">—</option>@foreach ($entries as $e)<option value="{{ $e->id }}" @selected((string) old('catalogue_entry_id') === (string) $e->id)>{{ $e->profile_name }}</option>@endforeach</select></div>
</div>
<div class="row">
<div><label for="name">{{ __('catalogue.name') }}</label><input id="name" name="name" required maxlength="150" value="{{ old('name') }}"></div>
<div><label for="phone">{{ __('catalogue.phone') }}</label><input id="phone" name="phone" required maxlength="20" value="{{ old('phone') }}"></div>
</div>
<label for="message">{{ __('catalogue.message') }}</label>
<textarea id="message" name="message" rows="4" required>{{ old('message') }}</textarea>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('catalogue.enquiries.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
