@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
@php $missingBiz = app(\App\Tenancy\TenantContext::class)->get()?->missingInvoiceProfileFields() ?? []; @endphp
@if (!empty($missingBiz))
    <div class="alert alert-warning no-print" style="margin-bottom:1rem">
        Business profile incomplete ({{ implode(', ', $missingBiz) }}). <a href="{{ route('settings.edit') }}">Update settings</a> before sharing invoices.
    </div>
@endif
<div class="actions no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    <a class="btn secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></a>
    @if ($invoice->party->phone)
        <form method="post" action="{{ route('invoices.share', $invoice) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.share_bill') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button></form>
        <form method="post" action="{{ route('invoices.email', $invoice) }}" style="display:inline">@csrf<button class="btn secondary" type="submit">Email invoice</button></form>
    @endif
    <a class="btn secondary" href="{{ route('parties.show', $invoice->party) }}">{{ $invoice->party->name }}</a>
    @if ($invoice->status !== 'void')
        <a class="btn secondary" href="{{ route('invoices.edit', $invoice) }}">{{ __('messages.edit_invoice') }}</a>
    @endif
    @if ($invoice->status !== 'void' && $invoice->paid_paise === 0)
        <form method="post" action="{{ route('invoices.void', $invoice) }}" onsubmit="return confirm(@js(__('messages.void_confirm')))">
            @csrf
            <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.void') }}</button>
        </form>
    @endif
</div>

<div class="card">
    @php
        $allowedThemes = ['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'];
        $theme = $invoice->theme ?? ($tenant->business_type === 'driving_school' ? 'driving-school' : 'default');
        if (! in_array($theme, $allowedThemes, true)) {
            $theme = $tenant->business_type === 'driving_school' ? 'driving-school' : 'default';
        }
        $labels = \App\Support\InvoiceThemeConfig::all($tenant, $theme);
        $amountInWords = filled($labels['amount_in_words'] ?? null)
            ? $labels['amount_in_words']
            : \App\Support\Money::inWords((int) $invoice->total_paise);
    @endphp
    @include('invoices.themes.' . $theme, ['invoice' => $invoice, 'tenant' => $tenant, 'labels' => $labels, 'amountInWords' => $amountInWords, 'pdf' => false])
</div>

@if ($invoice->status !== 'void')
<div class="card no-print">
    <h2>{{ __('messages.credit_notes') }}</h2>
    @forelse ($invoice->creditNotes as $note)
        <p><strong>{{ $note->number }}</strong>A· {{ $note->issue_date->format('d/m/Y') }}A· @inr((int) $note->amount_paise)A· {{ $note->reason }}
        <a href="{{ route('credit-notes.pdf', $note) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }}</a></p>
    @empty
        <p class="muted">{{ __('messages.nothing_yet') }}</p>
    @endforelse
    @if ($invoice->duePaise() > 0)
    <form method="post" action="{{ route('invoices.credit-notes.store', $invoice) }}">
        @csrf
        <div class="row">
            <div><label for="cn_amount">{{ __('messages.credit_note_amount') }}</label><input id="cn_amount" type="number" step="0.01" min="0.01" name="amount" required></div>
            <div><label for="cn_date">{{ __('messages.issue_date') }}</label><input id="cn_date" type="date" name="issue_date" required value="{{ today()->toDateString() }}"></div>
            <div><label for="cn_reason">{{ __('messages.credit_note_reason') }}</label><input id="cn_reason" name="reason" maxlength="255"></div>
        </div>
        <div class="actions"><button class="btn secondary">{{ __('messages.credit_note_create') }}</button></div>
    </form>
    @endif
</div>
@endif
@endsection

