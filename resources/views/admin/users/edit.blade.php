@extends('layouts.admin')
@section('title', __('admin.edit_user'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.edit_user') }}: {{ $user->name }}</h1>
    <a href="{{ route('admin.users.show', $user) }}">← {{ __('admin.back_to_users') }}</a>
</div>

<form class="card" method="post" action="{{ route('admin.users.update', $user) }}">
    @csrf
    @method('PUT')
    @include('admin.users._form')
    <div class="actions">
        <button class="btn" type="submit">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('admin.users.show', $user) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
