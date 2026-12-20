@extends('layouts.app')
@section('title', 'Sales / Tax Report')
@section('content')
<div class="page-head">
    <div>
        <h1>Sales / Tax Report</h1>
        <p class="muted">Invoice and payment totals for the selected period. Export CSV for accounting.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn secondary" href="{{ route('reports.outstanding') }}">Outstanding</a>
        <a class="btn secondary" href="{{ route('reports.party-ledger') }}">Party ledger</a>
        <a class="btn secondary" href="{{ route('reports.sales', array_merge(request()->query(), ['export' => 'invoices_csv'])) }}">Export invoices CSV</a>
        <a class="btn secondary" href="{{ route('reports.sales', array_merge(request()->query(), ['export' => 'payments_csv'])) }}">Export payments CSV</a>
    </div>
</div>

<form method="get" class="card" style="margin-bottom:1rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
    <div>
        <label for="from">From</label>
        <input id="from" type="date" name="from" value="{{ $from }}">
    </div>
    <div>
        <label for="to">To</label>
        <input id="to" type="date" name="to" value="{{ $to }}">
    </div>
    <button class="btn" type="submit">Apply</button>
</form>

<div class="cards" style="margin-bottom:1rem">
    <div class="card"><div class="muted">Invoices</div><div style="font-size:1.3rem;font-weight:800">{{ $summary['invoice_count'] }}</div></div>
    <div class="card"><div class="muted">Subtotal</div><div style="font-size:1.3rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($summary['subtotal_paise']) }}</div></div>
    <div class="card"><div class="muted">Tax</div><div style="font-size:1.3rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($summary['tax_paise']) }}</div></div>
    <div class="card"><div class="muted">Total billed</div><div style="font-size:1.3rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($summary['total_paise']) }}</div></div>
    <div class="card"><div class="muted">Collected</div><div style="font-size:1.3rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($summary['collected_paise']) }}</div></div>
    <div class="card"><div class="muted">Due (billed)</div><div style="font-size:1.3rem;font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($summary['due_paise']) }}</div></div>
</div>

<div class="card" style="margin-bottom:1rem">
    <h2 style="margin-top:0">Tax breakup</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>CGST</th><th>SGST</th><th>IGST</th><th>Total tax</th></tr></thead>
            <tbody><tr>
                <td>₹{{ \App\Support\Money::fromPaise($summary['cgst_paise']) }}</td>
                <td>₹{{ \App\Support\Money::fromPaise($summary['sgst_paise']) }}</td>
                <td>₹{{ \App\Support\Money::fromPaise($summary['igst_paise']) }}</td>
                <td>₹{{ \App\Support\Money::fromPaise($summary['tax_paise']) }}</td>
            </tr></tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:1rem">
    <h2 style="margin-top:0">Invoices ({{ $summary['invoice_count'] }})</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Invoice</th><th>Party</th><th>Date</th><th>Status</th><th class="right">Tax</th><th class="right">Total</th><th class="right">Due</th></tr></thead>
            <tbody>
            @forelse ($invoices as $inv)
                <tr>
                    <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
                    <td>{{ $inv->party?->name }}</td>
                    <td>{{ $inv->issue_date?->format('d/m/Y') }}</td>
                    <td>{{ ucfirst($inv->status) }}</td>
                    <td class="right">₹{{ \App\Support\Money::fromPaise($inv->tax_paise) }}</td>
                    <td class="right">₹{{ \App\Support\Money::fromPaise($inv->total_paise) }}</td>
                    <td class="right">₹{{ \App\Support\Money::fromPaise($inv->duePaise()) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No invoices in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($summary['invoice_count'] > 200)<p class="muted">Showing first 200. Use CSV export for full list.</p>@endif
</div>

<div class="card">
    <h2 style="margin-top:0">Payments ({{ $summary['payment_count'] }})</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Date</th><th>Party</th><th>Method</th><th>Reference</th><th class="right">Amount</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td>{{ $p->paid_on?->format('d/m/Y') }}</td>
                    <td>{{ $p->party?->name }}</td>
                    <td>{{ $p->method }}</td>
                    <td>{{ $p->reference ?: '—' }}</td>
                    <td class="right">₹{{ \App\Support\Money::fromPaise($p->amount_paise) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No payments in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($summary['payment_count'] > 200)<p class="muted">Showing first 200. Use CSV export for full list.</p>@endif
</div>
@endsection
