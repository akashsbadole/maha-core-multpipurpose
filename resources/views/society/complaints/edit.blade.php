@extends('layouts.app')
@section('title', __('society.edit_complaint'))
@section('content')
<h1>{{ __('society.edit_complaint') }}</h1>
<form class="card" method="post" action="{{ route('society.complaints.update', $complaint) }}">
    @csrf
    @method('PUT')
    <div class="row">
        <div>
            <label for="flat_id">{{ __('society.flat') }}</label>
            <select id="flat_id" name="flat_id">
                <option value="">— {{ __('society.common_area') }}</option>
                @foreach ($flats as $f)
                    <option value="{{ $f->id }}" @selected((int) old('flat_id', $complaint->flat_id) === $f->id)>{{ $f->label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="category">{{ __('society.category') }}</label>
            <select id="category" name="category">
                @foreach (\App\Society\Models\Complaint::CATEGORIES as $c)
                    <option value="{{ $c }}" @selected(old('category', $complaint->category) === $c)>{{ __('society.cat_' . $c) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status">{{ __('messages.status') }}</label>
            <select id="status" name="status">
                @foreach (\App\Society\Models\Complaint::STATUSES as $s)
                    <option value="{{ $s }}" @selected(old('status', $complaint->status) === $s)>{{ __('society.cstatus_' . $s) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <label for="title">{{ __('society.title') }}</label>
    <input id="title" name="title" required maxlength="150" value="{{ old('title', $complaint->title) }}">
    <label for="description">{{ __('society.description') }}</label>
    <textarea id="description" name="description" rows="4" maxlength="2000">{{ old('description', $complaint->description) }}</textarea>
    <label for="resolution_note">{{ __('society.resolution_note') }}</label>
    <textarea id="resolution_note" name="resolution_note" rows="3" maxlength="2000">{{ old('resolution_note', $complaint->resolution_note) }}</textarea>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('society.complaints.show', $complaint) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
