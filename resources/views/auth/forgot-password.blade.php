@extends('layouts.guest')
@section('title', __('messages.forgot_password'))
@section('content')
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <h2>{{ __('messages.forgot_password') }}</h2>
    <p class="muted">{{ __('messages.forgot_password_help') }}</p>
    <label for="email">{{ __('messages.email') }}</label>
    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required autofocus maxlength="120" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    @error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="actions"><button class="btn">{{ __('messages.send_reset_link') }}</button></div>
    <p class="muted"><a href="{{ route('login') }}">{{ __('messages.back_to_login') }}</a></p>
</form>
@endsection
