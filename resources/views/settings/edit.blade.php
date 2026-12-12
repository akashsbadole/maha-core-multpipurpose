@extends('layouts.app')
@section('title', __('settings.title'))
@section('content')
<h1>{{ __('settings.title') }}</h1>

<form class="card" method="post" action="{{ route('settings.update') }}">
    @csrf @method('PUT')
    <h2>{{ __('settings.business') }}</h2>
    <label for="name">{{ __('messages.business_name') }}</label>
    <input id="name" name="name" required maxlength="120" value="{{ old('name', $biz->name) }}">
    <div class="row">
        <div>
            <label for="phone">{{ __('messages.phone') }}</label>
            <input id="phone" name="phone" type="tel" inputmode="numeric" value="{{ old('phone', $biz->phone ? substr($biz->phone, 2) : '') }}">
        </div>
        <div>
            <label for="gstin">{{ __('messages.gstin') }}</label>
            <input id="gstin" name="gstin" maxlength="20" value="{{ old('gstin', $biz->gstin) }}" style="text-transform:uppercase">
        </div>
        <div>
            <label for="invoice_prefix">{{ __('settings.invoice_prefix') }}</label>
            <input id="invoice_prefix" name="invoice_prefix" required maxlength="10" value="{{ old('invoice_prefix', $biz->invoice_prefix) }}">
        </div>
    </div>
    <label for="address">{{ __('messages.address') }}</label>
    <textarea id="address" name="address" rows="2" maxlength="500">{{ old('address', $biz->address) }}</textarea>
    <p class="muted">{{ __('settings.gst_note') }}</p>

    <h2 style="margin-top:1.2rem">{{ __('settings.whatsapp') }}</h2>
    <p class="muted">{{ __('settings.whatsapp_help') }}</p>
    <div class="row">
        <div>
            <label for="whatsapp_phone_number_id">{{ __('settings.wa_phone_id') }}</label>
            <input id="whatsapp_phone_number_id" name="whatsapp_phone_number_id" inputmode="numeric" value="{{ old('whatsapp_phone_number_id', $biz->whatsapp_phone_number_id) }}">
        </div>
        <div>
            <label for="whatsapp_token">{{ __('settings.wa_token') }}</label>
            <input id="whatsapp_token" name="whatsapp_token" type="password" autocomplete="off" placeholder="{{ $biz->hasWhatsAppApi() ? '••••••••' : '' }}">
        </div>
    </div>
    @if ($biz->hasWhatsAppApi())
        <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="clear_whatsapp" value="1" style="width:auto"> {{ __('settings.clear_whatsapp') }}</label>
    @endif

    <div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>

<form class="card" method="post" action="{{ route('account.password') }}">
    @csrf
    <h2>{{ __('settings.change_password') }}</h2>
    <div class="row">
        <div><label for="current_password">{{ __('settings.current_password') }}</label><input id="current_password" name="current_password" type="password" required></div>
        <div><label for="password">{{ __('settings.new_password') }}</label><input id="password" name="password" type="password" required minlength="8"></div>
        <div><label for="password_confirmation">{{ __('messages.password_confirm') }}</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"></div>
    </div>
    <div class="actions"><button class="btn secondary">{{ __('settings.change_password') }}</button></div>
</form>

<p><a href="{{ route('staff.index') }}">{{ __('settings.staff_title') }} →</a></p>
@endsection
