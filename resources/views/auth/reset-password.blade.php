@extends('layouts.guest')
@section('title', __('messages.reset_password'))
@section('content')
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <h2>{{ __('messages.reset_password') }}</h2>
    <p class="muted">{{ __('messages.reset_password_help') }}</p>
    <label for="email">{{ __('messages.email') }}</label>
    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email', $email) }}" required maxlength="120" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    @error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="password">{{ __('messages.new_password') }}</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" autofocus @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
    @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
    @error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="actions"><button class="btn">{{ __('messages.reset_password') }}</button></div>
    <p class="muted"><a href="{{ route('login') }}">{{ __('messages.back_to_login') }}</a></p>
</form>
@endsection
