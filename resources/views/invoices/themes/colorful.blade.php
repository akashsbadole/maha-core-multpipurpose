{{-- Colorful invoice theme --}}
<style>
    .inv-colorful { font-family: mukta, sans-serif; color: #1d2430; }
    .inv-colorful .head { background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color: #fff; padding: 20px; border-radius: 8px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: baseline; }
    .inv-colorful .head .supplier h1 { margin: 0; font-size: 18px; }
    .inv-colorful .head .supplier .muted { color: #bfdbfe; font-size: 12px; margin: 3px 0; }
    .inv-colorful .head .meta { text-align: right; }
    .inv-colorful .head .meta .doc-type { color: #93c5fd; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; }
    .inv-colorful .head .meta .number { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
    .inv-colorful .head .meta .date { font-size: 12px; color: #bfdbfe; }
    .inv-colorful .badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: bold; margin-top: 8px; }
    .inv-colorful .badge.paid { background: #10b981; color: #fff; }
    .inv-colorful .badge.unpaid { background: #f59e0b; color: #fff; }
    .inv-colorful .badge.partial { background: #3b82f6; color: #fff; }
    .inv-colorful .badge.void { background: #ef4444; color: #fff; }
    .inv-colorful .bill-to { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; }
    .inv-colorful .bill-to span.muted { color: #64748b; font-size: 11px; }
    .inv-colorful .bill-to strong { display: block; margin-top: 4px; color: #1d2430; }
    .inv-colorful table.items { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 12px; }
    .inv-colorful table.items thead { background: #2563eb; color: #fff; }
    .inv-colorful table.items th { padding: 10px 8px; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
    .inv-colorful table.items th.r, .inv-colorful table.items td.r { text-align: right; }
    .inv-colorful table.items td { padding: 10px 8px; border-bottom: 1px solid #e2e8f0; }
    .inv-colorful table.items tr:nth-child(even) td { background: #f8fafc; }
    .inv-colorful table.items td.item-desc { font-weight: 600; color: #1d2430; }
    .inv-colorful table.totals { width: 45%; float: right; border-collapse: collapse; font-size: 12px; }
    .inv-colorful table.totals td { padding: 8px 4px; border-bottom: 1px solid #e2e8f0; }
    .inv-colorful table.totals td.r { text-align: right; }
    .inv-colorful table.totals tr.total td { font-weight: bold; color: #2563eb; border-top: 2px solid #2563eb; font-size: 14px; padding-top: 12px; }
    .inv-colorful .notes { margin-top: 16px; font-size: 11px; color: #64748b; font-style: italic; }
    .inv-colorful .supply-info { font-size: 11px; color: #64748b; margin-bottom: 12px; }
</style>

<div class="inv-colorful">
    <div class="head">
        <div class="supplier">
            <h1>{{ $invoice->supplier_name ?? $tenant->name }}</h1>
            @if ($invoice->supplier_address ?? $tenant->address)<div class="muted">{{ $invoice->supplier_address ?? $tenant->address }}</div>@endif
            @if ($invoice->supplier_phone ?? $tenant->phone)<div class="muted">+{{ $invoice->supplier_phone ?? $tenant->phone }}</div>@endif
            @if ($invoice->supplier_gstin ?? $tenant->gstin)<div class="muted">GSTIN: {{ $invoice->supplier_gstin ?? $tenant->gstin }}</div>@endif
        </div>
        <div class="meta">
            <div class="doc-type">{{ __('messages.tax_invoice') }}</div>
            <div class="number">{{ $invoice->number }}</div>
            <div class="date">{{ __('messages.issue_date') }}: {{ $invoice->issue_date->format('d/m/Y') }}</div>
            @if ($invoice->due_date)<div class="date">{{ __('messages.due_date') }}: {{ $invoice->due_date->format('d/m/Y') }}</div>@endif
            <span class="badge {{ $invoice->status }}">{{ __('messages.status_' . $invoice->status) }}</span>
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
