@extends('layouts.app')
@section('title', $invoice->number)
@section('content')
<div class="actions no-print">
    <button class="btn" onclick="window.print()">{{ __('messages.print') }}</button>
    <a class="btn secondary" href="{{ route('invoices.pdf', $invoice) }}" target="_blank">{{ __('messages.download_pdf') }}</a>
    @if ($invoice->party->phone)
        <form method="post" action="{{ route('invoices.share', $invoice) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.share_bill') }}</button></form>
    @endif
    <a class="btn secondary" href="{{ route('parties.show', $invoice->party) }}">{{ $invoice->party->name }}</a>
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
        <table>
            <thead>
            <tr>
                <th>#</th><th>{{ __('messages.item_description') }}</th><th class="right">{{ __('messages.qty') }}</th>
                <th class="right">{{ __('messages.rate') }}</th><th class="right">{{ __('messages.gst_percent') }}</th><th class="right">{{ __('messages.taxable_value') }}</th><th class="right">{{ __('messages.line_total') }}</th>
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
        <tr><td>{{ __('messages.subtotal') }}</td><td class="right">@inr($invoice->subtotal_paise)</td></tr>
        @if ($invoice->tax_paise > 0)
            <tr><td>{{ __('messages.cgst') }}</td><td class="right">@inr($cgst)</td></tr>
            <tr><td>{{ __('messages.sgst') }}</td><td class="right">@inr($sgst)</td></tr>
        @endif
        <tr><td><strong>{{ __('messages.total') }}</strong></td><td class="right"><strong>@inr($invoice->total_paise)</strong></td></tr>
        <tr><td>{{ __('messages.paid') }}</td><td class="right">@inr($invoice->paid_paise)</td></tr>
        <tr><td>{{ __('messages.due') }}</td><td class="right">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td></tr>
    </table>

    @if ($invoice->tax_inclusive)<p class="muted">{{ __('messages.prices_incl_note') }}</p>@endif
    @if ($invoice->notes)<p class="muted">{{ $invoice->notes }}</p>@endif
</div>
@endsection
