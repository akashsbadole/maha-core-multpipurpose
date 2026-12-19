@extends('layouts.app')
@section('title', __('settings.invoice_theme_title'))
@section('content')
<h1>{{ __('settings.invoice_theme_title') }}</h1>
<p class="muted">{{ __('settings.invoice_theme_help') }}</p>

<form class="card" method="post" action="{{ route('invoice-theme.update') }}">
    @csrf @method('PUT')
    @error('invoice_theme')<p class="bad" role="alert">{{ $message }}</p>@enderror

    <h2>{{ __('settings.composition_theme') }}</h2>
    <p class="muted">{{ __('settings.composition_theme_help') }}</p>

    <div class="row">
        <div style="min-width:260px">
            <label for="document_type">{{ $labels['document_type'] ?? __('messages.invoice_theme_composition') }}</label>
            <input id="document_type" name="document_type" maxlength="200" value="{{ old('document_type', $labels['document_type'] ?? '') }}" @error('document_type') aria-invalid="true" @enderror>
            @error('document_type')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="gstin_label">{{ __('messages.gstin') }} label</label>
            <input id="gstin_label" name="gstin_label" maxlength="60" value="{{ old('gstin_label', $labels['gstin_label'] ?? '') }}" @error('gstin_label') aria-invalid="true" @enderror>
            @error('gstin_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="composition_banner">Composition banner text</label>
            <input id="composition_banner" name="composition_banner" maxlength="200" value="{{ old('composition_banner', $labels['composition_banner'] ?? '') }}" @error('composition_banner') aria-invalid="true" @enderror>
            @error('composition_banner')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="row">
        <div style="min-width:260px">
            <label for="business_subtitle">Business subtitle / tagline</label>
            <input id="business_subtitle" name="business_subtitle" maxlength="200" value="{{ old('business_subtitle', $labels['business_subtitle'] ?? '') }}" @error('business_subtitle') aria-invalid="true" @enderror>
            @error('business_subtitle')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="bill_no_label">{{ __('messages.invoice_no') }} label</label>
            <input id="bill_no_label" name="bill_no_label" maxlength="60" value="{{ old('bill_no_label', $labels['bill_no_label'] ?? '') }}" @error('bill_no_label') aria-invalid="true" @enderror>
            @error('bill_no_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="date_label">{{ __('messages.issue_date') }} label</label>
            <input id="date_label" name="date_label" maxlength="60" value="{{ old('date_label', $labels['date_label'] ?? '') }}" @error('date_label') aria-invalid="true" @enderror>
            @error('date_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="row">
        <div style="min-width:260px">
            <label for="phone_label">{{ __('messages.phone') }} label</label>
            <input id="phone_label" name="phone_label" maxlength="60" value="{{ old('phone_label', $labels['phone_label'] ?? '') }}" @error('phone_label') aria-invalid="true" @enderror>
            @error('phone_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="billed_to">{{ __('messages.bill_to') }} label</label>
            <input id="billed_to" name="billed_to" maxlength="100" value="{{ old('billed_to', $labels['billed_to'] ?? '') }}" @error('billed_to') aria-invalid="true" @enderror>
            @error('billed_to')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="training_details">Training details section title</label>
            <input id="training_details" name="training_details" maxlength="100" value="{{ old('training_details', $labels['training_details'] ?? '') }}" @error('training_details') aria-invalid="true" @enderror>
            @error('training_details')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <h3 style="margin-top:1rem">{{ __('settings.column_labels') }}</h3>
    <div class="row">
        <div style="min-width:260px">
            <label for="column_number"># column</label>
            <input id="column_number" name="column_number" maxlength="10" value="{{ old('column_number', $labels['column_number'] ?? '') }}" @error('column_number') aria-invalid="true" @enderror>
            @error('column_number')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="column_description">{{ __('messages.item_description') }} column</label>
            <input id="column_description" name="column_description" maxlength="100" value="{{ old('column_description', $labels['column_description'] ?? '') }}" @error('column_description') aria-invalid="true" @enderror>
            @error('column_description')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="column_sac">{{ __('messages.hsn_sac') }} column</label>
            <input id="column_sac" name="column_sac" maxlength="40" value="{{ old('column_sac', $labels['column_sac'] ?? '') }}" @error('column_sac') aria-invalid="true" @enderror>
            @error('column_sac')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="row">
        <div style="min-width:260px">
            <label for="column_qty">{{ __('messages.qty') }} column</label>
            <input id="column_qty" name="column_qty" maxlength="40" value="{{ old('column_qty', $labels['column_qty'] ?? '') }}" @error('column_qty') aria-invalid="true" @enderror>
            @error('column_qty')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="column_rate">{{ __('messages.rate') }} column</label>
            <input id="column_rate" name="column_rate" maxlength="40" value="{{ old('column_rate', $labels['column_rate'] ?? '') }}" @error('column_rate') aria-invalid="true" @enderror>
            @error('column_rate')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="column_amount">{{ __('messages.amount') }} column</label>
            <input id="column_amount" name="column_amount" maxlength="40" value="{{ old('column_amount', $labels['column_amount'] ?? '') }}" @error('column_amount') aria-invalid="true" @enderror>
            @error('column_amount')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <h3 style="margin-top:1rem">{{ __('settings.totals_labels') }}</h3>
    <div class="row">
        <div style="min-width:260px">
            <label for="total_value_label">Total value label</label>
            <input id="total_value_label" name="total_value_label" maxlength="200" value="{{ old('total_value_label', $labels['total_value_label'] ?? '') }}" @error('total_value_label') aria-invalid="true" @enderror>
            @error('total_value_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="amount_in_words_label">{{ __('settings.amount_in_words_label') }}</label>
            <input id="amount_in_words_label" name="amount_in_words_label" maxlength="100" value="{{ old('amount_in_words_label', $labels['amount_in_words_label'] ?? '') }}" @error('amount_in_words_label') aria-invalid="true" @enderror>
            @error('amount_in_words_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="payment_mode_label">{{ __('settings.payment_mode_label') }}</label>
            <input id="payment_mode_label" name="payment_mode_label" maxlength="100" value="{{ old('payment_mode_label', $labels['payment_mode_label'] ?? '') }}" @error('payment_mode_label') aria-invalid="true" @enderror>
            @error('payment_mode_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <div class="row">
        <div style="min-width:260px">
            <label for="payment_mode_value">{{ __('settings.payment_mode_value') }}</label>
            <input id="payment_mode_value" name="payment_mode_value" maxlength="100" value="{{ old('payment_mode_value', $labels['payment_mode_value'] ?? '') }}" @error('payment_mode_value') aria-invalid="true" @enderror>
            @error('payment_mode_value')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="total_amount_label">{{ __('messages.total') }} label</label>
            <input id="total_amount_label" name="total_amount_label" maxlength="100" value="{{ old('total_amount_label', $labels['total_amount_label'] ?? '') }}" @error('total_amount_label') aria-invalid="true" @enderror>
            @error('total_amount_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="received_label">{{ __('messages.paid') }} label</label>
            <input id="received_label" name="received_label" maxlength="100" value="{{ old('received_label', $labels['received_label'] ?? '') }}" @error('received_label') aria-invalid="true" @enderror>
            @error('received_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="balance_due_label">{{ __('messages.due') }} label</label>
            <input id="balance_due_label" name="balance_due_label" maxlength="100" value="{{ old('balance_due_label', $labels['balance_due_label'] ?? '') }}" @error('balance_due_label') aria-invalid="true" @enderror>
            @error('balance_due_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <h3 style="margin-top:1rem">{{ __('settings.terms') }}</h3>
    <div class="row">
        <div style="min-width:260px">
            <label for="terms_title">{{ __('settings.terms_title') }}</label>
            <input id="terms_title" name="terms_title" maxlength="100" value="{{ old('terms_title', $labels['terms_title'] ?? '') }}" @error('terms_title') aria-invalid="true" @enderror>
            @error('terms_title')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>
    <label for="terms_body">{{ __('settings.terms_body') }}</label>
    <textarea id="terms_body" name="terms_body" rows="4" maxlength="2000" @error('terms_body') aria-invalid="true" @enderror>{{ old('terms_body', $labels['terms_body'] ?? '') }}</textarea>
    @error('terms_body')<p class="bad" role="alert">{{ $message }}</p>@enderror

    <h3 style="margin-top:1rem">{{ __('settings.signatory') }}</h3>
    <div class="row">
        <div style="min-width:260px">
            <label for="signatory_prefix">{{ __('settings.signatory_prefix') }}</label>
            <input id="signatory_prefix" name="signatory_prefix" maxlength="60" value="{{ old('signatory_prefix', $labels['signatory_prefix'] ?? '') }}" @error('signatory_prefix') aria-invalid="true" @enderror>
            @error('signatory_prefix')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
        <div style="min-width:260px">
            <label for="signatory_label">{{ __('settings.signatory_label') }}</label>
            <input id="signatory_label" name="signatory_label" maxlength="100" value="{{ old('signatory_label', $labels['signatory_label'] ?? '') }}" @error('signatory_label') aria-invalid="true" @enderror>
            @error('signatory_label')<p class="bad" role="alert">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="actions"><button class="btn">{{ __('messages.save') }}</button></div>
</form>

<p><a href="{{ route('settings.edit') }}">{{ __('messages.back_to_settings') }} →</a></p>
@endsection
