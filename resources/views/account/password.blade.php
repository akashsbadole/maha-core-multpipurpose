@extends('layouts.app')
@section('title', __('settings.change_password'))
@section('content')
<h1>{{ __('settings.change_password') }}</h1>

<form class="card" method="post" action="{{ route('account.email') }}">
    @csrf
    <h2>{{ __('settings.account_email') }}</h2>
    <p class="muted">{{ __('settings.account_email_help') }}</p>
    <label for="email">{{ __('messages.email') }}</label>
    <input id="email" name="email" type="email" autocomplete="email" maxlength="120" value="{{ old('email', $user->email) }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    @error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="email_current_password">{{ __('settings.current_password') }}</label>
    <input id="email_current_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" aria-describedby="email_current_password-error" @enderror>
    @error('current_password')<p id="email_current_password-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="actions">
        <button class="btn">{{ __('settings.save_email') }}</button>
    </div>
</form>

<form class="card" method="post" action="{{ route('account.password') }}">
    @csrf
    <h2>{{ __('settings.change_password') }}</h2>
    <div class="row">
        <div>
            <label for="current_password">{{ __('settings.current_password') }}</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
            @error('current_password')<p id="current_password-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password">{{ __('settings.new_password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
            @error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="actions">
        <button class="btn">{{ __('settings.change_password') }}</button>
        <a class="btn secondary" href="{{ route('dashboard') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
