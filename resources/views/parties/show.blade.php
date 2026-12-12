@extends('layouts.app')
@section('title', $party->name)
@section('content')
<div class="card">
    <div class="inv-head">
        <div>
            <h1 style="margin:0">{{ $party->name }}</h1>
            <div class="muted">{{ $party->phone ? '+' . $party->phone : '' }} {{ $party->gstin ? '· GSTIN ' . $party->gstin : '' }}</div>
            @if ($party->address)<div class="muted">{{ $party->address }}</div>@endif
        </div>
        <div style="text-align:right">
            <div class="muted">{{ __('messages.balance') }}</div>
            <div class="stat"><span class="value {{ $balance > 0 ? 'bad' : 'ok' }}" style="font-size:1.6rem;font-weight:700">@inr($balance)</span></div>
            @if ($advance > 0)<div class="muted">{{ __('messages.advance') }}: @inr($advance)</div>@endif
        </div>
    </div>
    <div class="actions no-print">
        <a class="btn" href="{{ route('invoices.create', ['party_id' => $party->id]) }}">+ {{ __('messages.new_invoice') }}</a>
        <a class="btn secondary" href="{{ route('payments.create', $party) }}">{{ __('messages.receive_payment') }}</a>
        @if ($party->phone && $balance > 0)
            <form method="post" action="{{ route('reminders.store', $party) }}" target="_blank" style="display:inline">
                @csrf
                <button class="btn wa">{{ __('messages.send_reminder') }}</button>
            </form>
        @endif
        <a class="btn secondary" href="{{ route('parties.statement.pdf', $party) }}" target="_blank">{{ __('messages.statement_pdf') }}</a>
        @if ($party->phone)
            <form method="post" action="{{ route('parties.statement.share', $party) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.share_statement') }}</button></form>
        @endif
        <a class="btn secondary" href="{{ route('parties.edit', $party) }}">{{ __('messages.edit_customer') }}</a>
    </div>
</div>

<div class="card table-scroll">
    <h2>{{ __('messages.ledger') }}</h2>
    <table>
        <thead>
        <tr>
            <th>{{ __('messages.date') }}</th><th>{{ __('messages.particulars') }}</th>
            <th class="right">{{ __('messages.debit') }}</th><th class="right">{{ __('messages.credit') }}</th><th class="right">{{ __('messages.balance') }}</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($statement['rows'] as $row)
            <tr>
                <td>{{ $row['date'] ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y') : '' }}</td>
                <td>
                    @if ($row['kind'] === 'opening')
                        {{ __('messages.opening') }}
                    @elseif ($row['kind'] === 'invoice')
                        <a href="{{ route('invoices.show', $row['id']) }}">{{ $row['label'] }}</a>
                    @else
                        {{ $row['label'] }}
                    @endif
                </td>
                <td class="right">{{ $row['debit_paise'] ? \App\Support\Money::inr($row['debit_paise']) : '' }}</td>
                <td class="right">{{ $row['credit_paise'] ? \App\Support\Money::inr($row['credit_paise']) : '' }}</td>
                <td class="right">@inr($row['balance_paise'])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
