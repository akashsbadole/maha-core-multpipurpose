@extends('layouts.guest')
@section('title', __('messages.login'))
@section('content')
<form method="post" action="{{ url('/login') }}">
    @csrf
    <h2>{{ __('messages.login') }}</h2>
    <label for="phone">{{ __('messages.phone') }}</label>
    <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" required autofocus>
    <label for="password">{{ __('messages.password') }}</label>
    <input id="password" name="password" type="password" required>
    <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="remember" value="1" style="width:auto"> {{ __('messages.remember_me') }}</label>
    <div class="actions"><button class="btn">{{ __('messages.login') }}</button></div>
    <p class="muted">{{ __('messages.no_account') }} <a href="{{ route('register') }}">{{ __('messages.register') }}</a></p>
</form>
@endsection
