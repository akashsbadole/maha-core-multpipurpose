@extends('layouts.admin')
@section('title', __('admin.add_tenant'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.add_tenant') }}</h1>
    <a href="{{ route('admin.tenants.index') }}">← {{ __('admin.back_to_tenants') }}</a>
</div>

<form class="card" method="post" action="{{ route('admin.tenants.store') }}">
    @csrf

    <fieldset class="adm-fieldset">
        <legend>{{ __('admin.business_information') }}</legend>
        <div class="adm-form-grid">
            <div>
                <label for="business_name">{{ __('messages.business_name') }}</label>
                <input id="business_name" name="business_name" autocomplete="organization" required maxlength="120" value="{{ old('business_name') }}" @error('business_name') aria-invalid="true" aria-describedby="business_name-error" @enderror>
                @error('business_name')<p id="business_name-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="business_type">{{ __('messages.business_type') }}</label>
                <select id="business_type" name="business_type" @error('business_type') aria-invalid="true" aria-describedby="business_type-error" @enderror>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(old('business_type', 'retail') === $type)>{{ __('messages.type_' . $type) }}</option>
                    @endforeach
                </select>
                @error('business_type')<p id="business_type-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="plan">{{ __('admin.plan') }}</label>
                <select id="plan" name="plan" @error('plan') aria-invalid="true" aria-describedby="plan-error" @enderror>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan }}" @selected(old('plan', 'trial') === $plan)>{{ __('admin.plan_' . $plan) }}</option>
                    @endforeach
                </select>
                @error('plan')<p id="plan-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="phone">{{ __('messages.phone') }}</label>
                <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="gstin">{{ __('messages.gstin') }}</label>
                <input id="gstin" name="gstin" maxlength="20" value="{{ old('gstin') }}" style="text-transform:uppercase" @error('gstin') aria-invalid="true" aria-describedby="gstin-error" @enderror>
                @error('gstin')<p id="gstin-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <label for="address">{{ __('messages.address') }}</label>
        <textarea id="address" name="address" rows="2" maxlength="500" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address') }}</textarea>
        @error('address')<p id="address-error" class="bad" role="alert">{{ $message }}</p>@enderror
    </fieldset>

    <fieldset class="adm-fieldset">
        <legend>{{ __('admin.owner_login') }}</legend>
        <div class="adm-form-grid">
            <div>
                <label for="owner_name">{{ __('admin.owner_name') }}</label>
                <input id="owner_name" name="owner_name" autocomplete="name" required maxlength="80" value="{{ old('owner_name') }}" @error('owner_name') aria-invalid="true" aria-describedby="owner_name-error" @enderror>
                @error('owner_name')<p id="owner_name-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="owner_phone">{{ __('admin.owner_phone') }}</label>
                <input id="owner_phone" name="owner_phone" type="tel" autocomplete="tel" inputmode="numeric" required value="{{ old('owner_phone') }}" @error('owner_phone') aria-invalid="true" aria-describedby="owner_phone-error" @enderror>
                @error('owner_phone')<p id="owner_phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="owner_password">{{ __('admin.owner_password') }}</label>
                <input id="owner_password" name="owner_password" type="password" autocomplete="new-password" required minlength="8" aria-describedby="owner_password-hint @error('owner_password') owner_password-error @enderror" @error('owner_password') aria-invalid="true" @enderror>
                <p id="owner_password-hint" class="adm-hint">{{ __('admin.password_new_hint') }}</p>
                @error('owner_password')<p id="owner_password-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="owner_password_confirmation">{{ __('messages.password_confirm') }}</label>
                <input id="owner_password_confirmation" name="owner_password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('owner_password_confirmation') aria-invalid="true" aria-describedby="owner_password_confirmation-error" @enderror>
                @error('owner_password_confirmation')<p id="owner_password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
    </fieldset>

    <div class="actions">
        <button class="btn" type="submit">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('admin.tenants.index') }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
