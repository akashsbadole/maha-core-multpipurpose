@extends('layouts.app')
@section('title', __('retail.collections_title'))
@section('content')
<h1>{{ __('retail.collections_title') }}</h1>

<div class="card stat" style="max-width:320px">
    <div class="label">{{ __('messages.total_receivable') }}</div>
    <div class="value bad">@inr($totalDue)</div>
</div>
<p class="muted">{{ __('retail.aging_note') }}</p>

<div class="card table-scroll">
    <table><caption class="visually-hidden">{{ __('retail.collections_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('messages.customer') }}</th>
            <th scope="col" class="right">{{ __('messages.balance') }}</th>
            @foreach ($buckets as $b)<th scope="col" class="right">{{ __('retail.days', ['range' => $b]) }}</th>@endforeach
            <th scope="col">{{ __('retail.promise') }}</th>
            <th scope="col" class="no-print"><span class="visually-hidden">{{ __('messages.actions') }}</span></th>
        </tr>
        </thead>
        <tbody>
        @forelse ($parties as $p)
            @php($a = $aging[$p->id] ?? null)
            @php($pr = $promises[$p->id] ?? null)
            <tr>
                <td><a href="{{ route('parties.show', $p) }}">{{ $p->name }}</a><div class="muted">{{ $p->phone ? '+' . $p->phone : '' }}</div></td>
                <td class="right"><strong>@inr($p->balance_paise)</strong></td>
                @foreach ($buckets as $b)
                    <td class="right {{ $b === '90+' && $a && $a[$b] > 0 ? 'bad' : '' }}">{{ $a && $a[$b] > 0 ? \App\Support\Money::inr($a[$b]) : '—' }}</td>
                @endforeach
                <td>
                    @if ($pr)
                        @php($prStatus = $pr->status ?? 'pending')
                        @if ($prStatus === 'fulfilled')
                            <span class="ok">{{ __('retail.promise_fulfilled_on', ['date' => ($pr->fulfilled_at ?? $pr->updated_at)?->format('d/m/Y') ?? '—']) }}</span>
                        @elseif ($prStatus === 'cancelled')
                            <span class="muted">{{ __('retail.promise_cancelled', ['date' => $pr->promised_on->format('d/m/Y')]) }}</span>
                        @else
                            @php($prOverdue = $pr->promised_on->isPast() && ! $pr->promised_on->isToday())
                            <span class="{{ $prOverdue ? 'bad' : 'ok' }}">{{ __($prOverdue ? 'retail.promise_pending_overdue' : 'retail.promise_pending', ['date' => $pr->promised_on->format('d/m/Y')]) }}</span>
                            <span class="muted">({{ __('retail.promise_status_pending') }})</span>
                        @endif
                        @if ($pr->note)<div class="muted">{{ $pr->note }}</div>@endif
                        <div class="actions no-print" style="margin-top:.3rem">
                            @if ($prStatus === 'pending')
                                <form method="post" action="{{ route('retail.collections.fulfil', $pr) }}" style="display:inline">@csrf<button class="btn secondary" aria-label="{{ __('retail.fulfil_promise_for', ['name' => $p->name]) }}">{{ __('retail.fulfil') }}</button></form>
                                <form method="post" action="{{ route('retail.collections.cancel', $pr) }}" style="display:inline">@csrf<button class="btn secondary" aria-label="{{ __('retail.cancel_promise_for', ['name' => $p->name]) }}">{{ __('retail.cancel_promise') }}</button></form>
                            @endif
                            <form method="post" action="{{ route('retail.collections.promise.destroy', $pr) }}" style="display:inline" onsubmit="return confirm(@js(__('retail.promise_delete_confirm')))">@csrf @method('DELETE')<button class="btn link" aria-label="{{ __('retail.delete_promise_for', ['name' => $p->name]) }}">{{ __('retail.delete_promise') }}</button></form>
                        </div>
                    @else
                        <span class="muted">—</span>
                    @endif
                    <form method="post" action="{{ route('retail.collections.promise', $p) }}" class="no-print" style="display:flex;gap:.3rem;margin-top:.3rem">
                        @csrf
                        <input type="date" name="promised_on" min="{{ now()->toDateString() }}" required style="min-width:130px" aria-label="{{ __('retail.promise_date_for', ['name' => $p->name]) }}">
                        <input name="note" maxlength="200" placeholder="{{ __('messages.notes') }}" aria-label="{{ __('retail.promise_note_for', ['name' => $p->name]) }}">
                        <button class="btn secondary" aria-label="{{ __('messages.save_promise_for', ['name' => $p->name]) }}">{{ __('messages.save') }}</button>
                    </form>
                </td>
                <td class="right no-print" style="white-space:nowrap">
                    <a class="btn secondary" href="{{ route('payments.create', $p) }}" aria-label="{{ __('messages.receive_payment_from', ['name' => $p->name]) }}">{{ __('messages.receive_payment') }}</a>
                    @if ($p->phone)
                        <form method="post" action="{{ route('reminders.store', $p) }}" target="_blank" style="display:inline">@csrf<button class="btn wa" aria-label="{{ __('messages.send_reminder_to_new_window', ['name' => $p->name]) }}">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button></form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">{{ __('retail.no_dues') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
