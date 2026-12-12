@extends('layouts.admin')
@section('title', __('admin.add_user'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.add_user') }}</h1>
    <a href="{{ route('admin.users.index') }}">← {{ __('admin.back_to_users') }}</a>
</div>

<form class="card" method="post" action="{{ route('admin.users.store') }}">
    @csrf
    @include('admin.users._form')
    <div class="actions">
        <button class="btn" type="submit">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('admin.users.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
