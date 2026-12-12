@extends('layouts.app')
@section('title', __('pharmacy.refills_title'))
@section('content')
<h1>{{ __('pharmacy.refills_title') }}</h1>
<p class="muted">{{ __('pharmacy.refills_help') }}</p>

<div class="card table-scroll">
    <table>
        <thead><tr><th>{{ __('pharmacy.due_on') }}</th><th>{{ __('messages.customer') }}</th><th>{{ __('pharmacy.medicine') }}</th><th>{{ __('messages.status') }}</th><th class="no-print"></th></tr></thead>
        <tbody>
        @forelse ($refills as $r)
            <tr>
                <td class="{{ $r->due_on->isPast() && ! $r->due_on->isToday() ? 'bad' : '' }}">{{ $r->due_on->format('d/m/Y') }}</td>
                <td><a href="{{ route('parties.show', $r->party) }}">{{ $r->party->name }}</a></td>
                <td>{{ $r->product->name }}</td>
                <td>{{ __('pharmacy.refill_' . $r->status) }}</td>
                <td class="right no-print" style="white-space:nowrap">
                    @if ($r->party->phone)
                        <form method="post" action="{{ route('pharmacy.refills.remind', $r) }}" target="_blank" style="display:inline">@csrf<button class="btn wa">{{ __('messages.send_reminder') }}</button></form>
                    @endif
                    <form method="post" action="{{ route('pharmacy.refills.done', $r) }}" style="display:inline">@csrf<button class="btn secondary">{{ __('pharmacy.mark_done') }}</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('pharmacy.no_refills_due') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
