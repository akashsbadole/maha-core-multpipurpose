@extends('layouts.app')
@section('title', 'Recurring Invoices')
@section('content')
<div class="page-head">
    <div>
        <h1>Recurring Invoices</h1>
        <p class="muted">Generate repeating invoices automatically (daily scheduler: 09:00 IST).</p>
    </div>
</div>

<form class="card" method="post" action="{{ route('recurring-invoices.store') }}" style="margin-bottom:1rem">
    @csrf
    <h2 style="margin-top:0">Create recurring template</h2>
    <div class="row">
        <div><label>Name *</label><input name="name" required maxlength="120" value="{{ old('name') }}" placeholder="Monthly retainer"></div>
        <div><label>Copy lines from invoice ID</label><input name="invoice_id" type="number" min="1" value="{{ old('invoice_id') }}" placeholder="Invoice ID"></div>
        <div>
            <label>Customer (if no invoice ID)</label>
            <select name="party_id">
                <option value="">Select...</option>
                @foreach($parties as $p)
                    <option value="{{ $p->id }}" @selected(old('party_id')==$p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Frequency</label>
            <select name="frequency">
                <option value="monthly" @selected(old('frequency')==='monthly')>Monthly</option>
                <option value="weekly" @selected(old('frequency')==='weekly')>Weekly</option>
            </select>
        </div>
        <div><label>Next run date</label><input type="date" name="next_run_on" required value="{{ old('next_run_on', today()->toDateString()) }}"></div>
        <div><label>Ends on (optional)</label><input type="date" name="ends_on" value="{{ old('ends_on') }}"></div>
    </div>
    <p class="muted" style="margin:.5rem 0 0">Minimal setup: enter an existing Invoice ID to copy its lines/tax/theme. Generated invoices are normal invoices.</p>
    <div class="actions"><button class="btn">Save recurring template</button></div>
</form>

<div class="card">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Name</th><th>Customer</th><th>Frequency</th><th>Next</th><th>Last run</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($items as $r)
                <tr>
                    <td>
                        <strong>{{ $r->name }}</strong>
                        @if($r->last_error)<div class="bad" style="font-size:.85em">Error: {{ $r->last_error }}</div>@endif
                        @if($r->last_invoice_id)<div class="muted" style="font-size:.85em">Last invoice: <a href="{{ route('invoices.show', $r->last_invoice_id) }}">#{{ $r->last_invoice_id }}</a></div>@endif
                    </td>
                    <td>{{ $r->party?->name ?? '—' }}</td>
                    <td>{{ ucfirst($r->frequency) }}</td>
                    <td>{{ $r->next_run_on?->format('d/m/Y') }}</td>
                    <td>{{ $r->last_run_on?->format('d/m/Y') ?? '—' }}</td>
                    <td>{{ $r->is_active ? 'Active' : 'Paused' }}</td>
                    <td style="white-space:nowrap">
                        <details style="display:inline-block">
                            <summary class="btn secondary" style="display:inline-block;cursor:pointer">Edit</summary>
                            <form method="post" action="{{ route('recurring-invoices.update', $r) }}" class="card" style="margin-top:.5rem;min-width:280px">
                                @csrf @method('PUT')
                                <label>Name</label><input name="name" value="{{ $r->name }}" required maxlength="120">
                                <label>Frequency</label>
                                <select name="frequency">
                                    <option value="monthly" @selected($r->frequency==='monthly')>Monthly</option>
                                    <option value="weekly" @selected($r->frequency==='weekly')>Weekly</option>
                                </select>
                                <label>Next run</label><input type="date" name="next_run_on" value="{{ $r->next_run_on?->toDateString() }}" required>
                                <label>Ends on</label><input type="date" name="ends_on" value="{{ $r->ends_on?->toDateString() }}">
                                <label style="display:flex;gap:.5rem;align-items:center;margin-top:.5rem"><input type="checkbox" name="is_active" value="1" @checked($r->is_active)> Active</label>
                                <div class="actions"><button class="btn secondary" type="submit">Save</button></div>
                            </form>
                        </details>
                        <form method="post" action="{{ route('recurring-invoices.toggle', $r) }}" style="display:inline">@csrf @method('PATCH')<button class="btn secondary" type="submit">{{ $r->is_active ? 'Pause' : 'Resume' }}</button></form>
                        <form method="post" action="{{ route('recurring-invoices.destroy', $r) }}" style="display:inline" onsubmit="return confirm('Delete recurring template?')">@csrf @method('DELETE')<button class="btn secondary" style="color:#b42318" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No recurring invoices yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $items->links() }}</div>
</div>
@endsection
