@extends('layouts.app')
@section('title', __('retail.bills_title'))
@section('content')
<h1>{{ __('retail.bills_title') }}</h1>

<form method="get" class="actions no-print" style="align-items:center">
    <label class="visually-hidden" for="q">{{ __('messages.search') }}</label>
    <input id="q" name="q" value="{{ $q }}" placeholder="{{ __('retail.search_bills') }}" aria-label="{{ __('retail.search_bills') }}" style="max-width:320px">
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <button class="btn secondary">{{ __('messages.search') }}</button>
    <a class="btn" href="{{ route('retail.bill.create') }}">+ {{ __('retail.new_bill') }}</a>
</form>

<div class="actions no-print">
    <a class="btn secondary" href="{{ route('retail.bills.index', array_filter(['q' => $q])) }}" @if (empty($status)) aria-current="page" @endif>{{ __('messages.all') }}</a>
    @foreach ($statuses as $s)
        <a class="btn secondary" href="{{ route('retail.bills.index', array_filter(['status' => $s, 'q' => $q])) }}" @if (($status ?? null) === $s) aria-current="page" @endif>{{ __('messages.status_' . $s) }}</a>
    @endforeach
</div>

<div class="card table-scroll">
    <table>
        <caption>{{ __('retail.bills_title') }}</caption>
        <thead>
        <tr>
            <th scope="col">{{ __('retail.bill_no') }}</th>
            <th scope="col">{{ __('messages.issue_date') }}</th>
            <th scope="col">{{ __('messages.customer') }}</th>
            <th scope="col" class="right">{{ __('messages.total') }}</th>
            <th scope="col">{{ __('messages.status') }}</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($bills as $b)
            <tr>
                <td><a href="{{ route('invoices.show', $b) }}">{{ $b->number }}</a></td>
                <td>{{ $b->issue_date->format('d/m/Y') }}</td>
                <td>{{ $b->party->name }}</td>
                <td class="right">@inr($b->total_paise)</td>
                <td><span class="badge {{ $b->status }}">{{ __('messages.status_' . $b->status) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">{{ __('retail.no_bills') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $bills->links() }}
@endsection
