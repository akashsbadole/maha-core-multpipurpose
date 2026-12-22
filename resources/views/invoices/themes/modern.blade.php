{{-- Modern invoice theme --}}
<style>
    .inv-modern { font-family: mukta, sans-serif; color: #1d2430; }
    .inv-modern .brand { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0; }
    .inv-modern .brand .business h2 { margin: 0; font-size: 20px; font-weight: 700; }
    .inv-modern .brand .business .muted { color: #64748b; font-size: 12px; margin: 2px 0; line-height: 1.5; }
    .inv-modern .brand .invoice-meta { text-align: right; }
    .inv-modern .brand .invoice-meta .label { color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 2px; }
    .inv-modern .brand .invoice-meta .value { font-size: 14px; font-weight: 600; margin-bottom: 4px; }
    .inv-modern .brand .invoice-meta .date { font-size: 12px; color: #64748b; }
    .inv-modern .status-chip { display: inline-block; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; margin-top: 10px; }
    .inv-modern .status-chip.paid { background: #dcfce7; color: #166534; }
    .inv-modern .status-chip.unpaid { background: #fef3c7; color: #92400e; }
    .inv-modern .status-chip.partial { background: #dbeafe; color: #1e40af; }
    .inv-modern .status-chip.void { background: #fee2e2; color: #991b1b; }
    .inv-modern .party-blocks { display: flex; gap: 24px; margin-bottom: 24px; }
    .inv-modern .party-card { flex: 1; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; }
    .inv-modern .party-card h3 { margin: 0 0 8px 0; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; }
    .inv-modern .party-card .name { font-weight: 700; font-size: 15px; color: #1d2430; margin-bottom: 4px; }
    .inv-modern .party-card .detail { font-size: 12px; color: #475569; margin: 2px 0; }
    .inv-modern .supply-bar { background: #f1f5f9; border-radius: 6px; padding: 10px 16px; font-size: 11px; color: #64748b; margin-bottom: 20px; display: flex; gap: 20px; }
    .inv-modern table.items { width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 12px; }
    .inv-modern table.items th { background: #fff; color: #64748b; font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px; padding: 12px 8px; border-bottom: 2px solid #e2e8f0; text-align: left; }
    .inv-modern table.items th.r, .inv-modern table.items td.r { text-align: right; }
    .inv-modern table.items td { padding: 12px 8px; border-bottom: 1px solid #f1f5f9; }
    .inv-modern table.items tr:last-child td { border-bottom: none; }
    .inv-modern table.items td.item-desc { font-weight: 600; color: #1d2430; }
    .inv-modern table.totals { width: 45%; float: right; border-collapse: collapse; font-size: 12px; margin-top: 0; }
    .inv-modern table.totals td { padding: 10px 4px; border-bottom: 1px solid #f1f5f9; }
    .inv-modern table.totals td.r { text-align: right; }
    .inv-modern table.totals tr.total td { font-weight: 700; color: #1d2430; border-top: 2px solid #1d2430; font-size: 15px; padding-top: 14px; }
    .inv-modern .notes { margin-top: 24px; font-size: 11px; color: #64748b; font-style: italic; padding: 12px 16px; background: #f8fafc; border-radius: 6px; border-left: 4px solid #2563eb; }
</style>

<div class="inv-modern">
    <div class="brand">
        <div class="business">
            <h2>{{ $invoice->supplier_name ?? $tenant->name }}</h2>
            @if ($invoice->supplier_address ?? $tenant->address)<div class="muted">{{ $invoice->supplier_address ?? $tenant->address }}</div>@endif
            @if ($invoice->supplier_phone ?? $tenant->phone)<div class="muted">+{{ $invoice->supplier_phone ?? $tenant->phone }}</div>@endif
            @if ($invoice->supplier_gstin ?? $tenant->gstin)<div class="muted">GSTIN: {{ $invoice->supplier_gstin ?? $tenant->gstin }}</div>@endif
        </div>
        <div class="invoice-meta">
            <div class="label">{{ __('messages.tax_invoice') }}</div>
            <div class="value">{{ $invoice->number }}</div>
            <div class="date">{{ __('messages.issue_date') }}: {{ $invoice->issue_date->format('d/m/Y') }}</div>
            @if ($invoice->due_date)<div class="date">{{ __('messages.due_date') }}: {{ $invoice->due_date->format('d/m/Y') }}</div>@endif
            <span class="status-chip {{ $invoice->status }}">{{ __('messages.status_' . $invoice->status) }}</span>
        </div>
    </div>

    <div class="party-blocks">
        <div class="party-card">
            <h3>{{ __('messages.bill_from') }}</h3>
            <div class="name">{{ $invoice->supplier_name ?? $tenant->name }}</div>
            @if ($invoice->supplier_gstin ?? $tenant->gstin)<div class="detail">GSTIN: {{ $invoice->supplier_gstin ?? $tenant->gstin }}</div>@endif
            @if ($invoice->supplier_phone ?? $tenant->phone)<div class="detail">+{{ $invoice->supplier_phone ?? $tenant->phone }}</div>@endif
        </div>
        <div class="party-card">
            <h3>{{ __('messages.bill_to') }}</h3>
            <div class="name">{{ $invoice->recipient_name ?? $invoice->party->name }}</div>
            @if ($invoice->recipient_gstin ?? $invoice->party->gstin)<div class="detail">GSTIN: {{ $invoice->recipient_gstin ?? $invoice->party->gstin }}</div>@endif
            @if ($invoice->recipient_phone ?? $invoice->party->phone)<div class="detail">+{{ $invoice->recipient_phone ?? $invoice->party->phone }}</div>@endif
            @if ($invoice->recipient_address ?? $invoice->party->address)<div class="detail">{{ $invoice->recipient_address ?? $invoice->party->address }}</div>@endif
        </div>
    </div>

    <div class="supply-bar">
        <span>{{ __('messages.place_of_supply') }}: {{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? '—' }} ({{ $invoice->place_of_supply_code ?? '—' }})</span>
        <span>{{ __('messages.' . $invoice->supply_type) }}</span>
        @if ($invoice->reverse_charge)<span>{{ __('messages.reverse_charge') }}</span>@endif
    </div>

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

    @if ($invoice->tax_inclusive)<div class="notes">{{ __('messages.prices_incl_note') }}</div>@endif
    @if ($invoice->notes)<div class="notes">{{ $invoice->notes }}</div>@endif

    @include('invoices.partials.signature-block')
</div>
