@extends('layouts.app')
@section('title', __('settings.title'))
@section('content')
<div class="page-head"><div><h1>{{ __('settings.title') }}</h1></div><div class="page-head-actions"><a class="btn secondary" href="{{ route('items.index') }}">Items / Services</a><a class="btn secondary" href="{{ route('recurring-invoices.index') }}">Recurring invoices</a></div></div>

<form class="card" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <h2>{{ __('settings.business') }}</h2>
    <label for="name">{{ __('messages.business_name') }}</label>
    <input id="name" name="name" autocomplete="organization" required maxlength="120" value="{{ old('name', $biz->name) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name')<p id="name-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div>
            <label for="phone">{{ __('messages.phone') }}</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="numeric" value="{{ old('phone', $biz->phone ? substr($biz->phone, 2) : '') }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
            @error('phone')<p id="phone-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="gstin">{{ __('messages.gstin') }}</label>
            <input id="gstin" name="gstin" maxlength="20" value="{{ old('gstin', $biz->gstin) }}" style="text-transform:uppercase" @error('gstin') aria-invalid="true" aria-describedby="gstin-error" @enderror>
            @error('gstin')<p id="gstin-error" class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="invoice_prefix">{{ __('settings.invoice_prefix') }}</label>
            <input id="invoice_prefix" name="invoice_prefix" required maxlength="3" value="{{ old('invoice_prefix', $biz->invoice_prefix) }}" @error('invoice_prefix') aria-invalid="true" aria-describedby="invoice_prefix-error" @enderror>
            @error('invoice_prefix')<p id="invoice_prefix-error" class="bad" role="alert">{{ $message }}</p>@enderror
            @if ($hasInvoices ?? false)
                <p class="muted">{{ __('messages.invoice_prefix_hint') }}</p>
            @endif
            @if (!empty($nextNumberPreview))
                <p class="muted">Next invoice number ({{ $invoiceFy ?? '' }}): <strong>{{ $nextNumberPreview }}</strong></p>
            @endif
        </div>
        <div>
            <label for="default_invoice_theme">Default invoice template</label>
            <select id="default_invoice_theme" name="default_invoice_theme">
                @php $themes = ['default'=>'Default','minimal'=>'Minimal','colorful'=>'Colorful','modern'=>'Modern','composition'=>'Composition','driving-school'=>'Driving School']; @endphp
                <option value="">Auto (by business type)</option>
                @foreach ($themes as $val => $label)
                    <option value="{{ $val }}" @selected(old('default_invoice_theme', $biz->default_invoice_theme) === $val)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="muted">Used as default for new invoices (can be changed per invoice).</p>
        </div>
    </div>
    <label for="address">{{ __('messages.address') }}</label>
    <textarea id="address" name="address" rows="2" maxlength="500" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address', $biz->address) }}</textarea>
    @error('address')<p id="address-error" class="bad" role="alert">{{ $message }}</p>@enderror
    <p class="muted">{{ __('settings.gst_note') }}</p>

    <label for="logo">{{ __('settings.logo') }}</label>
    <input id="logo" name="logo" type="file" accept="image/*" @error('logo') aria-invalid="true" aria-describedby="logo-error" @enderror>
    @error('logo')<p id="logo-error" class="bad" role="alert">{{ $message }}</p>@enderror
    @if ($biz->logo)
        <img src="{{ Storage::url($biz->logo) }}" alt="Logo" style="max-height:64px;margin-top:6px;border:1px solid #C5C6CF;border-radius:4px">
        <label style="display:flex;gap:.5rem;align-items:center;margin-top:6px"><input type="checkbox" name="clear_logo" value="1" style="width:auto"> {{ __('settings.clear_logo') }}</label>
    @endif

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

    <h2 style="margin-top:1.2rem">Sharing guard</h2>
    <label style="display:flex;gap:.5rem;align-items:center">
        <input type="checkbox" name="require_complete_profile_for_share" value="1" style="width:auto" @checked(old('require_complete_profile_for_share', $requireCompleteProfileForShare ?? false))>
        Require complete business profile before sharing invoices (address, phone, GST/bank details as applicable)
    </label>
    <p class="muted">When enabled, invoice share/email actions are blocked until missing profile fields are filled.</p>

    <div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>

<h2 style="margin-top:1.2rem">{{ __('settings.invoice_theme_title') }}</h2>
<p class="muted">{{ __('settings.invoice_theme_help') }}</p>

<form class="card" method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <input type="hidden" name="theme_only" value="1">
    <div class="row">
        <div style="min-width:260px">
            <label for="terms_title">{{ __('settings.terms_title') }}</label>
            <input id="terms_title" name="terms_title" maxlength="100" value="{{ old('terms_title', $termsTitle ?? '') }}" @error('terms_title') aria-invalid="true" @enderror>
            @error('terms_title')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <label for="terms_body">{{ __('settings.terms_body') }}</label>
    <textarea id="terms_body" name="terms_body" rows="4" maxlength="2000" @error('terms_body') aria-invalid="true" @enderror>{{ old('terms_body', $termsBody ?? '') }}</textarea>
    @error('terms_body')<p class="bad" role="alert">{{ $message }}</p>@enderror
    <div class="row">
        <div style="min-width:260px">
            <label for="signatory_label">{{ __('settings.signatory_label') }}</label>
            <input id="signatory_label" name="signatory_label" maxlength="100" value="{{ old('signatory_label', $signatoryLabel ?? '') }}" @error('signatory_label') aria-invalid="true" @enderror>
            @error('signatory_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="signatory_name">Signatory name (printed)</label>
            <input id="signatory_name" name="signatory_name" maxlength="120" value="{{ old('signatory_name', $signatoryName ?? '') }}" @error('signatory_name') aria-invalid="true" @enderror>
            @error('signatory_name')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="row" style="margin-top:.75rem">
        <div style="min-width:260px">
            <label for="stamp_image">{{ __('settings.stamp_image') }}</label>
            <input id="stamp_image" name="stamp_image" type="file" accept="image/*" @error('stamp_image') aria-invalid="true" aria-describedby="stamp_image-error" @enderror>
            @error('stamp_image')<p id="stamp_image-error" class="bad" role="alert">{{ $message }}</p>@enderror
            <p class="muted">{{ __('settings.invoice_image_help') }}</p>
            @if ($biz->stamp_image)
                @php $stampPreview = \App\Support\InvoiceAssets::imageSrc($biz->stamp_image); @endphp
                @if ($stampPreview)
                    <img src="{{ $stampPreview }}" alt="{{ __('settings.stamp_image') }}" style="max-height:72px;max-width:150px;margin-top:6px;border:1px solid #C5C6CF;border-radius:4px;background:#fff">
                @endif
                <label style="display:flex;gap:.5rem;align-items:center;margin-top:6px"><input type="checkbox" name="clear_stamp_image" value="1" style="width:auto"> {{ __('settings.clear_stamp_image') }}</label>
            @endif
        </div>
        <div style="min-width:260px">
            <label for="signature_image">{{ __('settings.signature_image') }}</label>
            <input id="signature_image" name="signature_image" type="file" accept="image/*" @error('signature_image') aria-invalid="true" aria-describedby="signature_image-error" @enderror>
            @error('signature_image')<p id="signature_image-error" class="bad" role="alert">{{ $message }}</p>@enderror
            <p class="muted">{{ __('settings.invoice_image_help') }}</p>
            @if ($biz->signature_image)
                @php $signaturePreview = \App\Support\InvoiceAssets::imageSrc($biz->signature_image); @endphp
                @if ($signaturePreview)
                    <img src="{{ $signaturePreview }}" alt="{{ __('settings.signature_image') }}" style="max-height:72px;max-width:180px;margin-top:6px;border:1px solid #C5C6CF;border-radius:4px;background:#fff">
                @endif
                <label style="display:flex;gap:.5rem;align-items:center;margin-top:6px"><input type="checkbox" name="clear_signature_image" value="1" style="width:auto"> {{ __('settings.clear_signature_image') }}</label>
            @endif
        </div>
    </div>
    <label for="bank_details">Bank / payment details (printed on invoice)</label>
    <textarea id="bank_details" name="bank_details" rows="3" maxlength="1000" placeholder="Bank name, A/C no, IFSC, UPI..." @error('bank_details') aria-invalid="true" @enderror>{{ old('bank_details', $bankDetails ?? '') }}</textarea>
    @error('bank_details')<p class="bad" role="alert">{{ $message }}</p>@enderror

    <div class="row" style="margin-top:.75rem">
        <div style="min-width:260px">
            <label for="upi_id">UPI ID (for payment QR/link on invoices)</label>
            <input id="upi_id" name="upi_id" maxlength="120" value="{{ old('upi_id', $biz->upi_id ?? '') }}" placeholder="yourname@bank" @error('upi_id') aria-invalid="true" @enderror>
            @error('upi_id')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>

<form class="card" method="post" action="{{ route('account.password') }}">
    @csrf
    <h2>{{ __('settings.change_password') }}</h2>
    <div class="row">
        <div><label for="current_password">{{ __('settings.current_password') }}</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>@error('current_password')<p id="current_password-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="password">{{ __('settings.new_password') }}</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>@error('password')<p id="password-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
        <div><label for="password_confirmation">{{ __('messages.password_confirm') }}</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" @error('password_confirmation') aria-invalid="true" aria-describedby="password_confirmation-error" @enderror>@error('password_confirmation')<p id="password_confirmation-error" class="bad" role="alert">{{ $message }}</p>@enderror</div>
    </div>
    <div class="actions"><button class="btn secondary">{{ __('settings.change_password') }}</button></div>
</form>

<p><a href="{{ route('staff.index') }}">{{ __('settings.staff_title') }} →</a></p>
@endsection
