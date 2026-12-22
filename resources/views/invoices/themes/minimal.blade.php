{{-- Minimal invoice theme --}}
<style>
    .inv-minimal { font-family: mukta, sans-serif; color: #1d2430; }
    .inv-minimal .head { border-bottom: 2px solid #1d2430; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: baseline; }
    .inv-minimal .supplier h1 { margin: 0; font-size: 16px; letter-spacing: 0.5px; text-transform: uppercase; }
    .inv-minimal .supplier .muted { font-size: 11px; color: #667085; margin: 2px 0; }
    .inv-minimal .meta { text-align: right; font-size: 12px; }
    .inv-minimal .meta .number { font-weight: bold; font-size: 14px; }
    .inv-minimal .bill-to { margin-bottom: 16px; }
    .inv-minimal .bill-to strong { display: block; margin-top: 4px; }
    .inv-minimal table.items { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12px; }
    .inv-minimal table.items th { background: #f5f7fa; color: #667085; font-size: 10px; text-transform: uppercase; padding: 8px 6px; border: 1px solid #e2e5e9; text-align: left; }
    .inv-minimal table.items th.r, .inv-minimal table.items td.r { text-align: right; }
    .inv-minimal table.items td { padding: 8px 6px; border: 1px solid #e2e5e9; }
    .inv-minimal table.items td.item-desc { font-weight: 500; }
    .inv-minimal table.totals { width: 45%; float: right; border-collapse: collapse; font-size: 12px; }
    .inv-minimal table.totals td { padding: 6px 4px; border-top: 1px solid #e2e5e9; }
    .inv-minimal table.totals td.r { text-align: right; }
    .inv-minimal table.totals tr.total td { font-weight: bold; border-top: 2px solid #1d2430; font-size: 13px; }
    .inv-minimal .notes { margin-top: 16px; font-size: 11px; color: #667085; font-style: italic; }
    .inv-minimal .supply-info { font-size: 11px; color: #667085; margin-bottom: 12px; }
</style>

<div class="inv-minimal">
    <div class="head">
        <div class="supplier">
            <h1>{{ $invoice->supplier_name ?? $tenant->name }}</h1>
            @if ($invoice->supplier_address ?? $tenant->address)<div class="muted">{{ $invoice->supplier_address ?? $tenant->address }}</div>@endif
            @if ($invoice->supplier_phone ?? $tenant->phone)<div class="muted">+{{ $invoice->supplier_phone ?? $tenant->phone }}</div>@endif
            @if ($invoice->supplier_gstin ?? $tenant->gstin)<div class="muted">GSTIN: {{ $invoice->supplier_gstin ?? $tenant->gstin }}</div>@endif
        </div>
        <div class="meta">
            <div class="muted">{{ __('messages.tax_invoice') }}</div>
            <div class="number">{{ __('messages.invoice_no') }}: {{ $invoice->number }}</div>
            <div>{{ __('messages.issue_date') }}: {{ $invoice->issue_date->format('d/m/Y') }}</div>
            @if ($invoice->due_date)<div>{{ __('messages.due_date') }}: {{ $invoice->due_date->format('d/m/Y') }}</div>@endif
        </div>
    </div>

    <div class="bill-to">
        <span class="muted">{{ __('messages.bill_to') }}:</span><br>
        <strong>{{ $invoice->recipient_name ?? $invoice->party->name }}</strong>
        @if ($invoice->recipient_phone ?? $invoice->party->phone)<br>+{{ $invoice->recipient_phone ?? $invoice->party->phone }}@endif
        @if ($invoice->recipient_gstin ?? $invoice->party->gstin)<br>GSTIN: {{ $invoice->recipient_gstin ?? $invoice->party->gstin }}@endif
        @if ($invoice->recipient_address ?? $invoice->party->address)<br>{{ $invoice->recipient_address ?? $invoice->party->address }}@endif
    </div>

    <p class="supply-info">{{ __('messages.place_of_supply') }}: {{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? '—' }} ({{ $invoice->place_of_supply_code ?? '—' }}) · {{ __('messages.' . $invoice->supply_type) }} @if ($invoice->reverse_charge) · {{ __('messages.reverse_charge') }} @endif</p>

    <table class="items"><caption class="visually-hidden">{{ __('messages.invoice_line_items') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.item_description') }}</th><th scope="col" class="r">{{ __('messages.hsn_sac') }}</th><th scope="col" class="r">{{ __('messages.qty') }}</th>
            <th scope="col" class="r">{{ __('messages.rate') }}</th><th scope="col" class="r">{{ __('messages.gst_percent') }}</th><th scope="col" class="r">{{ __('messages.taxable_value') }}</th><th scope="col" class="r">{{ __('messages.tax') }}</th><th scope="col" class="r">{{ __('messages.line_total') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($invoice->items as $n => $item)
            <tr>
                <td class="item-desc">{{ $item->description }}</td>
                <td class="r">{{ $item->hsn_sac_code ?? '—' }}</td>
                <td class="r">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }}</td>
                <td class="r">@inr($item->rate_paise)</td>
                <td class="r">{{ rtrim(rtrim((string) $item->gst_rate, '0'), '.') }}%</td>
                <td class="r">@inr($item->amount_paise)</td>
                <td class="r">@inr($item->tax_paise)</td>
                <td class="r">@inr($item->amount_paise + $item->tax_paise)</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('messages.subtotal') }}</td><td class="r">@inr($invoice->subtotal_paise)</td></tr>
        @if ($invoice->tax_paise > 0)
            @if ($invoice->supply_type === 'inter_state')
                <tr><td>{{ __('messages.igst') }}</td><td class="r">@inr($invoice->igst_paise)</td></tr>
            @else
                <tr><td>{{ __('messages.cgst') }}</td><td class="r">@inr($invoice->cgst_paise)</td></tr>
                <tr><td>{{ __('messages.sgst') }}</td><td class="r">@inr($invoice->sgst_paise)</td></tr>
            @endif
        @endif
        <tr class="total"><td>{{ __('messages.total') }}</td><td class="r">@inr($invoice->total_paise)</td></tr>
        <tr><td>{{ __('messages.paid') }}</td><td class="r">@inr($invoice->paid_paise)</td></tr>
        <tr><td>{{ __('messages.due') }}</td><td class="r">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td></tr>
    </table>

    @if ($invoice->tax_inclusive)<p class="notes">{{ __('messages.prices_incl_note') }}</p>@endif
    @if ($invoice->notes)<p class="notes">{{ $invoice->notes }}</p>@endif

    @include('invoices.partials.signature-block')
</div>
