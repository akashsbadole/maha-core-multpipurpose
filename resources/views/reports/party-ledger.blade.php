@extends('layouts.app')
@section('title', 'Party Ledger')
@section('content')
<div class="page-head">
    <div>
        <h1>Party Ledger</h1>
        <p class="muted">Statement of invoices, payments, and running balance for a party.</p>
    </div>
    <div class="page-head-actions">
        <a class="btn secondary" href="{{ route('reports.outstanding') }}">Outstanding</a>
        <a class="btn secondary" href="{{ route('reports.sales') }}">Sales report</a>
        @if ($party)
            <a class="btn secondary" href="{{ route('reports.party-ledger', ['party_id' => $party->id, 'export' => 'csv']) }}">Export CSV</a>
        @endif
    </div>
</div>

<form method="get" class="card" style="margin-bottom:1rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
    <div style="min-width:260px">
        <label for="party_id">Party</label>
        <select id="party_id" name="party_id">
            <option value="">Select party</option>
            @foreach ($parties as $p)
                <option value="{{ $p->id }}" @selected($party && $party->id === $p->id)>{{ $p->name }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn" type="submit">View ledger</button>
</form>

@if ($party && $statement)
    <div class="cards" style="margin-bottom:1rem">
        <div class="card"><div class="muted">Party</div><div style="font-size:1.2rem;font-weight:800">{{ $party->name }}</div></div>
        <div class="card"><div class="muted">Balance</div><div style="font-size:1.2rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($statement['balance_paise'] ?? 0) }}</div></div>
        <div class="card"><div class="muted">Advance</div><div style="font-size:1.2rem;font-weight:800">₹{{ \App\Support\Money::fromPaise($statement['advance_paise'] ?? 0) }}</div></div>
    </div>

    <div class="card">
        <div class="table-scroll">
            <table>
                <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="right">Debit</th><th class="right">Credit</th><th class="right">Balance</th></tr></thead>
                <tbody>
                @forelse (($statement['rows'] ?? []) as $row)
                    <tr>
                        <td>{{ !empty($row['date']) ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') : '—' }}</td>
                        <td>{{ $row['type'] ?? '' }}</td>
                        <td>{{ $row['reference'] ?? '' }}</td>
                        <td class="right">{{ ($row['debit_paise'] ?? 0) > 0 ? '₹'.\App\Support\Money::fromPaise($row['debit_paise']) : '—' }}</td>
                        <td class="right">{{ ($row['credit_paise'] ?? 0) > 0 ? '₹'.\App\Support\Money::fromPaise($row['credit_paise']) : '—' }}</td>
                        <td class="right" style="font-weight:700">₹{{ \App\Support\Money::fromPaise($row['balance_paise'] ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No ledger entries.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif ($partyId)
    <div class="card"><p class="muted">Party not found.</p></div>
@else
    <div class="card"><p class="muted">Select a party to view ledger.</p></div>
@endif
@endsection
