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
    <table>
        <thead>
        <tr>
            <th>{{ __('messages.customer') }}</th>
            <th class="right">{{ __('messages.balance') }}</th>
            @foreach ($buckets as $b)<th class="right">{{ __('retail.days', ['range' => $b]) }}</th>@endforeach
            <th>{{ __('retail.promise') }}</th>
            <th class="no-print"></th>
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
                        <span class="{{ $pr->promised_on->isPast() && ! $pr->promised_on->isToday() ? 'bad' : 'ok' }}">{{ $pr->promised_on->format('d/m/Y') }}</span>
                        @if ($pr->note)<div class="muted">{{ $pr->note }}</div>@endif
                    @else
                        <span class="muted">—</span>
                    @endif
                    <form method="post" action="{{ route('retail.collections.promise', $p) }}" class="no-print" style="display:flex;gap:.3rem;margin-top:.3rem">
                        @csrf
                        <input type="date" name="promised_on" min="{{ now()->toDateString() }}" required style="min-width:130px">
                        <input name="note" maxlength="200" placeholder="{{ __('messages.notes') }}">
                        <button class="btn secondary">{{ __('messages.save') }}</button>
                    </form>
                </td>
                <td class="right no-print" style="white-space:nowrap">
                    <a class="btn secondary" href="{{ route('payments.create', $p) }}">{{ __('messages.receive_payment') }}</a>
                    @if ($p->phone)
                        <form method="post" action="{{ route('reminders.store', $p) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.send_reminder') }}</button></form>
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
