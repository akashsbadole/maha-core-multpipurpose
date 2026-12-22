{{-- Default GST invoice theme --}}
<div class="inv-head">
    <div>
        <h1 style="margin:0">{{ $invoice->supplier_name ?? $tenant->name }}</h1>
        @if ($invoice->supplier_address ?? $tenant->address)<div class="muted">{{ $invoice->supplier_address ?? $tenant->address }}</div>@endif
        @if ($invoice->supplier_phone ?? $tenant->phone)<div class="muted">+{{ $invoice->supplier_phone ?? $tenant->phone }}</div>@endif
        @if ($invoice->supplier_gstin ?? $tenant->gstin)<div class="muted">GSTIN: {{ $invoice->supplier_gstin ?? $tenant->gstin }}</div>@endif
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
    <strong>{{ $invoice->recipient_name ?? $invoice->party->name }}</strong>
    @if ($invoice->recipient_phone ?? $invoice->party->phone)<br>+{{ $invoice->recipient_phone ?? $invoice->party->phone }}@endif
    @if ($invoice->recipient_gstin ?? $invoice->party->gstin)<br>GSTIN: {{ $invoice->recipient_gstin ?? $invoice->party->gstin }}@endif
    @if ($invoice->recipient_address ?? $invoice->party->address)<br>{{ $invoice->recipient_address ?? $invoice->party->address }}@endif
</p>
<p class="muted">{{ __('messages.place_of_supply') }}: {{ \App\Support\IndianStates::all()[$invoice->place_of_supply_code] ?? '—' }} ({{ $invoice->place_of_supply_code ?? '—' }}) · {{ __('messages.' . $invoice->supply_type) }} @if ($invoice->reverse_charge) · {{ __('messages.reverse_charge') }} @endif</p>

<div class="table-scroll">
    <table><caption class="visually-hidden">{{ __('messages.invoice_line_items') }}</caption>
        <thead>
        <tr>
            <th scope="col">#</th><th scope="col">{{ __('messages.item_description') }}</th><th scope="col">{{ __('messages.hsn_sac') }}</th><th scope="col" class="right">{{ __('messages.qty') }}</th>
            <th scope="col" class="right">{{ __('messages.rate') }}</th><th scope="col" class="right">{{ __('messages.gst_percent') }}</th><th scope="col" class="right">{{ __('messages.taxable_value') }}</th><th scope="col" class="right">{{ __('messages.tax') }}</th><th scope="col" class="right">{{ __('messages.line_total') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($invoice->items as $n => $item)
            <tr>
                <td>{{ $n + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td>{{ $item->hsn_sac_code ?? '—' }}</td>
                <td class="right">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }}</td>
                <td class="right">@inr($item->rate_paise)</td>
                <td class="right">{{ rtrim(rtrim((string) $item->gst_rate, '0'), '.') }}%</td>
                <td class="right">@inr($item->amount_paise)</td>
                <td class="right">@inr($item->tax_paise)</td>
                <td class="right">@inr($item->amount_paise + $item->tax_paise)</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<table class="totals">
    <tr><th scope="row">{{ __('messages.subtotal') }}</th><td class="right">@inr($invoice->subtotal_paise)</td></tr>
    @if ($invoice->tax_paise > 0)
        @if ($invoice->supply_type === 'inter_state')
            <tr><th scope="row">{{ __('messages.igst') }}</th><td class="right">@inr($invoice->igst_paise)</td></tr>
        @else
            <tr><th scope="row">{{ __('messages.cgst') }}</th><td class="right">@inr($invoice->cgst_paise)</td></tr>
            <tr><th scope="row">{{ __('messages.sgst') }}</th><td class="right">@inr($invoice->sgst_paise)</td></tr>
        @endif
    @endif
    <tr><th scope="row"><strong>{{ __('messages.total') }}</strong></th><td class="right"><strong>@inr($invoice->total_paise)</strong></td></tr>
    <tr><th scope="row">{{ __('messages.paid') }}</th><td class="right">@inr($invoice->paid_paise)</td></tr>
    <tr><th scope="row">{{ __('messages.due') }}</th><td class="right">@inr($invoice->status === 'void' ? 0 : $invoice->duePaise())</td></tr>
</table>

@if ($invoice->tax_inclusive)<p class="muted">{{ __('messages.prices_incl_note') }}</p>@endif
@if ($invoice->notes)<p class="muted">{{ $invoice->notes }}</p>@endif

@include('invoices.partials.signature-block')

<!-- Branding footer -->
<footer style="padding:6px 12px;text-align:center;font-size:7pt;color:#667085;border-top:1px solid #bbb;margin-top:8px">
<p style="margin:0">{{ __('messages.powered_by') }} <strong>appixen.com</strong> · {{ __('messages.free_trial_cta') }}</p>
</footer>
