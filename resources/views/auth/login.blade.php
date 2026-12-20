@extends('layouts.guest')
@section('title', __('messages.login'))
@section('content')
<form method="post" action="{{ url('/login') }}">
    @csrf
    <h2>{{ __('messages.login') }}</h2>
    <label for="phone">{{ __('messages.phone') }}</label>
    <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone') }}" required autofocus @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
    @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="password">{{ __('messages.password') }}</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
    @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="remember" value="1" style="width:auto"> {{ __('messages.remember_me') }}</label>
    <div class="actions"><button class="btn">{{ __('messages.login') }}</button></div>
    <p class="muted"><a href="{{ route('password.request') }}">{{ __('messages.forgot_password') }}</a></p>
    <p class="muted">{{ __('messages.no_account') }} <a href="{{ route('register') }}">{{ __('messages.register') }}</a></p>
</form>
@endsection
