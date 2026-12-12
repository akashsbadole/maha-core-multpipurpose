@extends('layouts.admin')
@section('title', __('admin.edit_tenant'))
@section('content')
<div class="adm-page-head">
    <h1>{{ __('admin.edit_tenant') }}: {{ $tenant->name }}</h1>
    <a href="{{ route('admin.tenants.show', $tenant) }}">← {{ __('admin.back_to_tenants') }}</a>
</div>

<form class="card" method="post" action="{{ route('admin.tenants.update', $tenant) }}">
    @csrf
    @method('PUT')

    <div class="adm-form-grid">
        <div>
            <label for="name">{{ __('messages.business_name') }}</label>
            <input id="name" name="name" autocomplete="organization" required maxlength="120" value="{{ old('name', $tenant->name) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="business_type">{{ __('messages.business_type') }}</label>
            <select id="business_type" name="business_type" @error('business_type') aria-invalid="true" aria-describedby="business_type-error" @enderror>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected(old('business_type', $tenant->business_type) === $type)>{{ __('messages.type_' . $type) }}</option>
                @endforeach
            </select>
            @error('business_type')<p id="business_type-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="plan">{{ __('admin.plan') }}</label>
            <select id="plan" name="plan" @error('plan') aria-invalid="true" aria-describedby="plan-error" @enderror>
                @foreach ($plans as $plan)
                    <option value="{{ $plan }}" @selected(old('plan', $tenant->plan) === $plan)>{{ __('admin.plan_' . $plan) }}</option>
                @endforeach
            </select>
            @error('plan')<p id="plan-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="phone">{{ __('messages.phone') }}</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone', $tenant->phone ? substr($tenant->phone, 2) : '') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="gstin">{{ __('messages.gstin') }}</label>
            <input id="gstin" name="gstin" maxlength="20" value="{{ old('gstin', $tenant->gstin) }}" style="text-transform:uppercase" @error('gstin') aria-invalid="true" aria-describedby="gstin-error" @enderror>
            @error('gstin')<p id="gstin-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="invoice_prefix">{{ __('settings.invoice_prefix') }}</label>
            <input id="invoice_prefix" name="invoice_prefix" required maxlength="10" value="{{ old('invoice_prefix', $tenant->invoice_prefix) }}" @error('invoice_prefix') aria-invalid="true" aria-describedby="invoice_prefix-error" @enderror>
            @error('invoice_prefix')<p id="invoice_prefix-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="trial_ends_at">{{ __('admin.trial_ends_at') }}</label>
            <input id="trial_ends_at" name="trial_ends_at" type="date" value="{{ old('trial_ends_at', $tenant->trial_ends_at?->toDateString()) }}" aria-describedby="trial_ends_at-hint @error('trial_ends_at') trial_ends_at-error @enderror" @error('trial_ends_at') aria-invalid="true" @enderror>
            <p id="trial_ends_at-hint" class="adm-hint">{{ __('admin.trial_none') }}</p>
            @error('trial_ends_at')<p id="trial_ends_at-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <label for="address">{{ __('messages.address') }}</label>
    <textarea id="address" name="address" rows="2" maxlength="500" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address', $tenant->address) }}</textarea>
    @error('address')<p id="address-error" class="bad" role="alert">{{ $message }}</p>@enderror

    @php $isActiveChecked = session()->hasOldInput() ? (bool) old('is_active') : (bool) $tenant->is_active; @endphp
    <div class="adm-check">
        <input id="is_active" name="is_active" type="checkbox" value="1" @checked($isActiveChecked)>
        <label for="is_active">{{ __('admin.active_account') }}</label>
    </div>
    @error('is_active')<p id="is_active-error" class="bad" role="alert">{{ $message }}</p>@enderror

    <div class="actions">
        <button class="btn" type="submit">{{ __('messages.save') }}</button>
        <a class="btn secondary" href="{{ route('admin.tenants.show', $tenant) }}">{{ __('messages.cancel') }}</a>
    </div>
</form>
@endsection
