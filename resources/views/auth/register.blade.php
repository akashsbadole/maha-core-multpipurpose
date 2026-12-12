@extends('layouts.guest')
@section('title', __('messages.register'))
@section('content')
<form method="post" action="{{ url('/register') }}">
    @csrf
    <h2>{{ __('messages.register') }}</h2>
    <p class="muted">{{ __('messages.trial_note') }}</p>
    <label for="business_name">{{ __('messages.business_name') }}</label>
    <input id="business_name" name="business_name" value="{{ old('business_name') }}" required maxlength="120">
    <label for="business_type">{{ __('messages.business_type') }}</label>
    <select id="business_type" name="business_type">
        @foreach (\App\Models\Tenant::TYPES as $type)
            <option value="{{ $type }}" @selected(old('business_type') === $type)>{{ __('messages.type_' . $type) }}</option>
        @endforeach
    </select>
    <label for="name">{{ __('messages.your_name') }}</label>
    <input id="name" name="name" value="{{ old('name') }}" required maxlength="80">
    <label for="phone">{{ __('messages.phone') }}</label>
    <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone') }}" required>
    <label for="password">{{ __('messages.password') }}</label>
    <input id="password" name="password" type="password" required minlength="8">
    <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8">
    <div class="actions"><button class="btn">{{ __('messages.register') }}</button></div>
    <p class="muted">{{ __('messages.have_account') }} <a href="{{ route('login') }}">{{ __('messages.login') }}</a></p>
</form>
@endsection
