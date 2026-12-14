@extends('layouts.app')
@section('title', $entry ? __('catalogue.edit_entry') : __('catalogue.add_entry'))
@section('content')
<h1>{{ $entry ? __('catalogue.edit_entry') : __('catalogue.add_entry') }}</h1>
<form class="card" method="post" enctype="multipart/form-data" action="{{ $entry ? route('catalogue.entries.update', $entry) : route('catalogue.entries.store') }}">
@csrf @if ($entry) @method('PUT') @endif
<div class="row">
<div><label for="profile_name">{{ __('catalogue.profile_name') }}</label><input id="profile_name" name="profile_name" required maxlength="150" value="{{ old('profile_name', $entry?->profile_name) }}"></div>
<div><label for="company_name">{{ __('catalogue.company_name') }}</label><input id="company_name" name="company_name" maxlength="150" placeholder="{{ $tenant->name ?? '' }}" value="{{ old('company_name', $entry?->company_name) }}"></div>
<div><label for="url">{{ __('catalogue.url') }}</label><input id="url" name="url" type="url" maxlength="500" value="{{ old('url', $entry?->url) }}"></div>
</div>
<div class="row">
<div><label for="price">{{ __('catalogue.price') }}</label><input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $entry && $entry->price_paise !== null ? \App\Support\Money::rupees($entry->price_paise) : '') }}"></div>
<div><label for="sort_order">{{ __('catalogue.sort_order') }}</label><input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $entry?->sort_order ?? 0) }}"></div>
<div><label for="photo">{{ __('catalogue.photo') }}</label><input id="photo" name="photo" type="file" accept="image/*"></div>
</div>
<label for="description">{{ __('catalogue.description') }}</label>
<textarea id="description" name="description" rows="3">{{ old('description', $entry?->description) }}</textarea>
<label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $entry?->is_active ?? true))> {{ __('catalogue.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('catalogue.entries.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
