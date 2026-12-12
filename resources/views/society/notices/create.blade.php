@extends('layouts.app')
@section('title', __('society.add_notice'))
@section('content')
<h1>{{ __('society.add_notice') }}</h1>
<form class="card" method="post" action="{{ route('society.notices.store') }}">
    @csrf
    <label for="title">{{ __('society.title') }}</label>
    <input id="title" name="title" required maxlength="150" value="{{ old('title') }}">
    <label for="body">{{ __('society.notice_body') }}</label>
    <textarea id="body" name="body" rows="8" required maxlength="5000">{{ old('body') }}</textarea>
    <div class="row">
        <div>
            <label for="posted_on">{{ __('messages.date') }}</label>
            <input id="posted_on" name="posted_on" type="date" required value="{{ old('posted_on', now()->toDateString()) }}">
        </div>
        <div>
            <label>&nbsp;</label>
            <label style="display:flex;gap:.5rem;align-items:center;margin:0"><input type="checkbox" name="pinned" value="1" style="width:auto" @checked(old('pinned'))> {{ __('society.pin_notice') }}</label>
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('society.notices.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
