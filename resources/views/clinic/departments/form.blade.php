@extends('layouts.app')
@section('title', $department ? __('clinic.edit_department') : __('clinic.new_department'))
@section('content')
<h1>{{ $department ? __('clinic.edit_department') : __('clinic.new_department') }}</h1>
<form class="card" method="post" action="{{ $department ? route('clinic.departments.update', $department) : route('clinic.departments.store') }}">
    @csrf @if ($department) @method('PUT') @endif
    <label for="name">{{ __('clinic.department_name') }}</label>
    <input id="name" name="name" required maxlength="120" value="{{ old('name', $department?->name) }}">
    <label for="description">{{ __('clinic.department_description') }}</label>
    <textarea id="description" name="description" rows="3" maxlength="2000">{{ old('description', $department?->description) }}</textarea>
    <div class="row">
        <div>
            <label for="sort_order">{{ __('clinic.sort_order') }}</label>
            <input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="{{ old('sort_order', $department?->sort_order ?? 0) }}">
        </div>
        <div>
            <label for="is_active">{{ __('clinic.active') }}</label>
            <input type="hidden" name="is_active" value="0">
            <label style="display:flex;gap:.5rem;align-items:center;font-weight:400"><input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $department?->is_active ?? true))> {{ __('clinic.active') }}</label>
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('clinic.departments.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
