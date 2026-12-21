@extends('layouts.app')
@section('title', 'Outstanding / Receivables')
@section('content')
<div class="page-head">
    <div>
        <h1>Outstanding / Receivables</h1>
        <p class="muted">Unpaid and partially paid invoices. Export CSV for accounting.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn secondary" href="{{ route('reports.sales') }}">Sales report</a>
        <a class="btn secondary" href="{{ route('reports.party-ledger') }}">Party ledger</a>
        <a class="btn secondary" href="{{ route('credit-notes.index') }}">Credit notes</a>
        <a class="btn secondary" href="{{ route('reports.outstanding', array_merge(request()->query(), ['export' => 'csv'])) }}">Export CSV</a>
    </div>
</div>

<div class="cards" style="margin-bottom:1rem">
    <div class="card"><div class="muted">Invoices</div><div style="font-size:1.4rem;font-weight:800">{{ $totals['count'] }}</div></div>
    <div class="card"><div class="muted">Total</div><div style="font-size:1.4rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($totals['total_paise']) }}</div></div>
    <div class="card"><div class="muted">Received</div><div style="font-size:1.4rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($totals['paid_paise']) }}</div></div>
    <div class="card"><div class="muted">Due</div><div style="font-size:1.4rem;font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($totals['due_paise']) }}</div></div>
</div>

@if (!empty($aging))
<div class="card" style="margin-bottom:1rem">
    <h2 style="margin:0 0 .75rem;font-size:1rem">Collections / Aging</h2>
    <div class="cards" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
        <div><div class="muted">Due today</div><div style="font-weight:800">₹{{ \App\Support\Money::fromPaise($aging['due_today']) }}</div></div>
        <div><div class="muted">Upcoming (7 days)</div><div style="font-weight:800">₹{{ \App\Support\Money::fromPaise($aging['upcoming_7']) }}</div></div>
        <div><div class="muted">Overdue 1-7 days</div><div style="font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($aging['overdue_1_7']) }}</div></div>
        <div><div class="muted">Overdue 8-30 days</div><div style="font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($aging['overdue_8_30']) }}</div></div>
        <div><div class="muted">Overdue 31-60 days</div><div style="font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($aging['overdue_31_60']) }}</div></div>
        <div><div class="muted">Overdue 60+ days</div><div style="font-weight:800;color:#b42318">₹{{ \App\Support\Money::fromPaise($aging['overdue_60_plus']) }}</div></div>
        <div><div class="muted">No due date</div><div style="font-weight:800">₹{{ \App\Support\Money::fromPaise($aging['no_due_date']) }}</div></div>
    </div>
</div>
@endif

<form method="get" class="card" style="margin-bottom:1rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
    <div>
        <label for="q">Search</label>
        <input id="q" name="q" value="{{ $q }}" placeholder="Invoice no. or party">
    </div>
    <label style="display:flex;gap:.5rem;align-items:center;padding-bottom:.6rem">
        <input type="checkbox" name="overdue" value="1" @checked($onlyOverdue)> Overdue only
    </label>
    <button class="btn" type="submit">Filter</button>
    <a class="btn secondary" href="{{ route('reports.outstanding') }}">Clear</a>
</form>

<div class="card">
    <div class="table-scroll">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Party</th>
                    <th>Issue</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th class="right">Total</th>
                    <th class="right">Paid</th>
                    <th class="right">Due</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $inv)
                    <tr>
                        <td><a href="{{ route('invoices.show', $inv) }}">{{ $inv->number }}</a></td>
                        <td>{{ $inv->party?->name }}</td>
                        <td>{{ $inv->issue_date?->format('d/m/Y') }}</td>
                        <td>{{ $inv->due_date?->format('d/m/Y') ?? '—' }}</td>
                        <td>{{ ucfirst($inv->status) }}</td>
                        <td class="right">₹{{ \App\Support\Money::fromPaise($inv->total_paise) }}</td>
                        <td class="right">₹{{ \App\Support\Money::fromPaise($inv->paid_paise) }}</td>
                        <td class="right" style="font-weight:700">₹{{ \App\Support\Money::fromPaise($inv->duePaise()) }}</td>
                        <td class="right">
                            @if ($inv->party)
                                <form method="post" action="{{ route('reminders.store', $inv->party) }}" style="display:inline">@csrf<button class="btn secondary" type="submit">Remind</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="muted">No outstanding invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $invoices->links() }}</div>
</div>
@endsection
