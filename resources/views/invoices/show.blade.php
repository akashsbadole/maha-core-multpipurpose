@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
<div class="actions no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    <a class="btn secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank" rel="noopener noreferrer">{{ __('messages.download_pdf') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></a>
    @if ($invoice->party->phone)
        <form method="post" action="{{ route('invoices.share', $invoice) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.share_bill') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button></form>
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
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $tenant->name }}</h1>
            @if ($tenant->address)<div class="muted">{{ $tenant->address }}</div>@endif
            @if ($tenant->phone)<div class="muted">+{{ $tenant->phone }}</div>@endif
            @if ($tenant->gstin)<div class="muted">GSTIN: {{ $tenant->gstin }}</div>@endif
        </div>
        <div style="text-align:right">
            <h2>{{ __('messages.tax_invoice') }}</h2>
            <div>{{ __('messages.invoice_no') }}: <strong>{{ $invoice->number }}</strong></div>
            <div>{{ __('messages.issue_date') }}: {{ $invoice->issue_date->format('d/m/Y') }}</div>
            @if ($invoice->due_date)<div>{{ __('messages.due_date') }}: {{ $invoice->due_date->format('d/m/Y') }}</div>@endif
            <span class="badge {{ $invoice->status }}">{{ __('messages.status_' . $invoice->status) }}</span>
        </div>
    </div>

    <p><span class="muted">{{ __('messages.bill_to') }}:</span><br>
        <strong>{{ $invoice->party->name }}</strong>
        @if ($invoice->party->phone)<br>+{{ $invoice->party->phone }}@endif
        @if ($invoice->party->gstin)<br>GSTIN: {{ $invoice->party->gstin }}@endif
        @if ($invoice->party->address)<br>{{ $invoice->party->address }}@endif
    </p>

    <div class="table-scroll">
        <table><caption class="visually-hidden">{{ __('messages.invoice_line_items') }}</caption>
            <thead>
            <tr>
                <th scope="col">#</th><th scope="col">{{ __('messages.item_description') }}</th><th scope="col" class="right">{{ __('messages.qty') }}</th>
                <th scope="col" class="right">{{ __('messages.rate') }}</th><th scope="col" class="right">{{ __('messages.gst_percent') }}</th><th scope="col" class="right">{{ __('messages.taxable_value') }}</th><th scope="col" class="right">{{ __('messages.line_total') }}</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($invoice->items as $n => $item)
                <tr>
                    <td>{{ $n + 1 }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }}</td>
                    <td class="right">@inr($item->rate_paise)</td>
                    <td class="right">{{ rtrim(rtrim((string) $item->gst_rate, '0'), '.') }}%</td>
                    <td class="right">@inr($item->amount_paise)</td>
                    <td class="right">@inr($item->amount_paise + $item->tax_paise)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <table class="totals">
        <tr><th scope="row">{{ __('messages.subtotal') }}</th><td class="right">@inr($invoice->subtotal_paise)</td></tr>
        @if ($invoice->tax_paise > 0)
            <tr><th scope="row">{{ __('messages.cgst') }}</th><td class="right">@inr($cgst)</td></tr>
            <tr><th scope="row">{{ __('messages.sgst') }}</th><td class="right">@inr($sgst)</td></tr>
        @endif
        <tr><th scope="row"><strong>{{ __('messages.total') }}</strong></th><td class="right"><strong>@inr($invoice->total_paise)</strong></td></tr>
        <tr><th scope="row">{{ __('messages.paid') }}</th><td class="right">@inr($invoice->paid_paise)</td></tr>
        <tr><th scope="row">{{ __('messages.due') }}</th><td class="right">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td></tr>
    </table>

    @if ($invoice->tax_inclusive)<p class="muted">{{ __('messages.prices_incl_note') }}</p>@endif
    @if ($invoice->notes)<p class="muted">{{ $invoice->notes }}</p>@endif
</div>

@if ($invoice->status !== 'void')
<div class="card no-print">
    <h2>{{ __('messages.credit_notes') }}</h2>
    @forelse ($invoice->creditNotes as $note)
        <p><strong>{{ $note->number }}</strong> · {{ $note->issue_date->format('d/m/Y') }} · @inr((int) $note->amount_paise) · {{ $note->reason }}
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
