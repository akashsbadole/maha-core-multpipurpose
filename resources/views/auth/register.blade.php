@extends('layouts.guest')
@section('title', __('messages.register'))
@section('content')
<form method="post" action="{{ url('/register') }}">
    @csrf
    <h2>{{ __('messages.register') }}</h2>
    <p class="muted">{{ __('messages.trial_note') }}</p>
    <label for="business_name">{{ __('messages.business_name') }}</label>
    <input id="business_name" name="business_name" autocomplete="organization" value="{{ old('business_name') }}" required maxlength="120" @error('business_name') aria-invalid="true" aria-describedby="business_name-error" @enderror>
    @error('business_name')<p id="business_name-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="business_type">{{ __('messages.business_type') }}</label>
    <select id="business_type" name="business_type" @error('business_type') aria-invalid="true" aria-describedby="business_type-error" @enderror>
        @foreach (\App\Models\Tenant::TYPES as $type)
            <option value="{{ $type }}" @selected(old('business_type') === $type)>{{ __('messages.type_' . $type) }}</option>
        @endforeach
    </select>
    @error('business_type')<p id="business_type-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="name">{{ __('messages.your_name') }}</label>
    <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="80" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="phone">{{ __('messages.phone') }}</label>
    <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
    @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="email">{{ __('messages.email_optional') }}</label>
    <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" maxlength="120" aria-describedby="email-hint @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror>
    <p id="email-hint" class="muted">{{ __('messages.email_hint') }}</p>
    @error('email')<p id="email-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="password">{{ __('messages.password') }}</label>
    <input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
    @error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <label for="password_confirmation">{{ __('messages.password_confirm') }}</label>
    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>
    @error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="actions"><button class="btn">{{ __('messages.register') }}</button></div>
    <p class="muted">{{ __('messages.have_account') }} <a href="{{ route('login') }}">{{ __('messages.login') }}</a></p>
</form>
@endsection
