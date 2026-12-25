@extends('layouts.app')
@section('title', 'Credit Notes')
@section('content')
@php
    $canSharePdf = auth()->user()?->hasPermission('pdf.share');
    $canEditInvoice = auth()->user()?->hasPermission('invoices.edit');
@endphp
<div class="page-head">
    <div>
        <h1>Credit Notes</h1>
        <p class="muted">Issued credit notes against invoices.</p>
    </div>
</div>

<div class="card">
    <div class="table-scroll">
        <table>
            <thead><tr><th>Date</th><th>Credit Note</th><th>Invoice</th><th>Party</th><th class="right">Amount</th><th>Status</th><th>Reason</th><th></th></tr></thead>
            <tbody>
            @forelse ($notes as $note)
                <tr>
                    <td>{{ $note->issue_date?->format('d/m/Y') }}</td>
                    <td>{{ $note->number }}</td>
                    <td>@if($note->invoice)<a href="{{ route('invoices.show', $note->invoice) }}">{{ $note->invoice->number }}</a>@else — @endif</td>
                    <td>{{ $note->invoice?->party?->name ?? '—' }}</td>
                    <td class="right">₹{{ \App\Support\Money::fromPaise($note->amount_paise) }}</td>
                    <td>{{ ucfirst($note->status ?? 'issued') }}@if($note->refund_reference) <span class="muted">({{ $note->refund_reference }})</span>@endif</td>
                    <td>{{ $note->reason ?: '—' }}</td>
                    <td style="white-space:nowrap">
                        @if ($canSharePdf)
                        <a class="btn secondary" href="{{ route('credit-notes.pdf', $note) }}" target="_blank">PDF</a>
                        @endif
                        @if ($canEditInvoice)
                        <form method="post" action="{{ route('credit-notes.update', $note) }}" style="display:inline-flex;gap:.25rem;align-items:center">
                            @csrf @method('PATCH')
                            <select name="status" style="width:auto">
                                @foreach (['issued','applied','refunded'] as $s)
                                    <option value="{{ $s }}" @selected(($note->status ?? 'issued')===$s)>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                            <input name="refund_reference" value="{{ $note->refund_reference }}" placeholder="Ref" style="width:90px">
                            <button class="btn secondary" type="submit">Save</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">No credit notes yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $notes->links() }}</div>
</div>
@endsection
