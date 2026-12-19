@extends('layouts.app')
@section('title', $flat->label)
@section('content')
<h1>{{ $flat->label }}</h1>
@if ($flat->party && $flat->party->phone && $balance > 0)
<form method="post" action="{{ route('reminders.store', $flat->party) }}" target="_blank" style="display:inline">
    @csrf
    <button class="btn wa">{{ __('messages.send_reminder') }} <span class="visually-hidden">{{ __('messages.opens_in_new_window') }}</span></button>
</form>
@endif

<div class="actions no-print">
    <a class="btn secondary" href="{{ route('society.flats.edit', $flat) }}">{{ __('society.edit_flat') }}</a>
    <a class="btn secondary" href="{{ route('society.flats.index') }}">{{ __('society.flats_title') }}</a>
    <form method="post" action="{{ route('society.flats.destroy', $flat) }}" onsubmit="return confirm(@js(__('society.delete_confirm')))">
        @csrf @method('DELETE')
        <button class="btn secondary" style="color:var(--bad);border-color:var(--bad)">{{ __('messages.remove') }}</button>
    </form>
</div>

<div class="card table-scroll">
    <table>
        <tbody>
            <tr><th scope="row">{{ __('society.wing') }}</th><td>{{ $flat->wing !== '' ? $flat->wing : '—' }}</td></tr>
            <tr><th scope="row">{{ __('society.flat_number') }}</th><td>{{ $flat->number }}</td></tr>
            <tr><th scope="row">{{ __('society.area_sqft') }}</th><td>{{ $flat->area_sqft !== null ? rtrim(rtrim(number_format($flat->area_sqft, 2, '.', ''), '0'), '.') . ' ' . __('society.sqft') : '—' }}</td></tr>
            <tr>
                <th scope="row">{{ __('society.member') }}</th>
                <td>
                    @if ($flat->party)
                        <a href="{{ route('parties.show', $flat->party) }}">{{ $flat->party->name }}</a>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
            <tr><th scope="row">{{ __('society.occupancy') }}</th><td>{{ __('society.occupancy_' . $flat->occupancy) }}</td></tr>
            <tr><th scope="row">{{ __('messages.phone') }}</th><td>{{ $flat->party?->phone ? '+' . $flat->party->phone : '—' }}</td></tr>
        </tbody>
    </table>
</div>

<div class="card table-scroll">
    <h2>{{ __('society.complaints_title') }}</h2>
    <table><caption class="visually-hidden">{{ __('society.complaints_title') }}</caption>
        <thead>
        <tr><th scope="col">{{ __('society.title') }}</th><th scope="col">{{ __('society.category') }}</th><th scope="col">{{ __('messages.status') }}</th><th scope="col">{{ __('messages.date') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($complaints as $c)
            <tr>
                <td><a href="{{ route('society.complaints.show', $c) }}">{{ $c->title }}</a></td>
                <td>{{ __('society.cat_' . $c->category) }}</td>
                <td><span class="badge {{ $c->status === 'resolved' ? 'paid' : ($c->status === 'in_progress' ? 'partial' : 'unpaid') }}">{{ __('society.cstatus_' . $c->status) }}</span></td>
                <td>{{ $c->created_at->timezone(config('app.timezone'))->format('d/m/Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card table-scroll">
    <h2>{{ __('society.maintenance_bills') }}</h2>
    <table><caption class="visually-hidden">{{ __('society.maintenance_bills') }}</caption>
        <thead>
        <tr><th scope="col">{{ __('society.period') }}</th><th scope="col" class="right">{{ __('messages.amount') }}</th><th scope="col">{{ __('messages.invoice_no') }}</th></tr>
        </thead>
        <tbody>
        @forelse ($bills as $b)
            <tr>
                <td>{{ \App\Society\Support\Period::label($b->period, $months) }}</td>
                <td class="right">@if ($b->invoice)@inr($b->invoice->total_paise)@else—@endif</td>
                <td>
                    @if ($b->invoice)
                        <a href="{{ route('invoices.show', $b->invoice) }}">{{ $b->invoice->number }}</a>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">{{ __('messages.nothing_yet') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
