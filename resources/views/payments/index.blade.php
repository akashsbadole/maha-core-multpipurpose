@extends('layouts.app')
@section('title', __('messages.payments_title'))
@section('content')
<h1>{{ __('messages.payments_title') }} — {{ $party->name }}</h1>

<div class="actions no-print">
    <a class="btn" href="{{ route('payments.create', $party) }}">{{ __('messages.receive_payment') }}</a>
    <a class="btn secondary" href="{{ route('parties.show', $party) }}">{{ $party->name }}</a>
</div>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('messages.payments_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.date') }}</th><th scope="col">{{ __('messages.method') }}</th>
            <th scope="col" class="right">{{ __('messages.amount') }}</th><th scope="col">{{ __('messages.reference') }}</th><th scope="col"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td>{{ $p->paid_on->format('d/m/Y') }}</td>
                <td>{{ __('messages.method_' . $p->method) }}</td>
                <td class="right">@inr($p->amount_paise)</td>
                <td>{{ $p->reference ?? '—' }}</td>
                <td class="right" style="white-space:nowrap">
                    <a class="btn secondary" href="{{ route('payments.receipt.pdf', $p) }}">Receipt</a>
                    @if ($party->phone)
                        <form method="post" action="{{ route('payments.receipt.share', $p) }}" style="display:inline" target="_blank">@csrf<button class="btn secondary" type="submit">Share</button></form>
                    @endif
                    <a class="btn secondary" href="{{ route('payments.edit', $p) }}" aria-label="{{ __('messages.edit_payment_on', ['date' => $p->paid_on->format('d/m/Y')]) }}">{{ __('messages.edit') }}</a>
                    <form method="post" action="{{ route('payments.destroy', $p) }}" style="display:inline" onsubmit="return confirm(@js(__('messages.payment_delete_confirm')))">
                        @csrf @method('DELETE')
                        <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)" aria-label="{{ __('messages.delete_payment_on', ['date' => $p->paid_on->format('d/m/Y')]) }}">{{ __('messages.delete') }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $payments->links() }}
@endsection
